<?php

/**
 * Restaura la última copia local en una base temporal para comprobar que se puede recuperar.
 * Nunca escribe en la base de la app y borra la base temporal al terminar, aunque falle.
 *
 * Uso: php scripts/probar-copia.php
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const TEST_DATABASE = 'garageos_prueba_copia';
const REQUIRED_TABLES = ['users', 'vehicles', 'maintenance_entries', 'workshops'];
const LOOPBACK_HOSTS = ['127.0.0.1', 'localhost', '::1'];
const RESTORE_TIMEOUT = 600;

function findPgRestore(): ?string
{
    $folder = rtrim((string) config('database.connections.pgsql.dump.dump_binary_path'), '/\\');

    $candidates = [
        $folder ? $folder.'/pg_restore.exe' : null,
        $folder ? $folder.'/pg_restore' : null,
        ...(glob('C:/laragon/bin/postgresql/*/bin/pg_restore.exe') ?: []),
        ...(glob('C:/Program Files/PostgreSQL/*/bin/pg_restore.exe') ?: []),
        '/usr/bin/pg_restore',
    ];

    // La versión más nueva: pg_restore puede leer copias de servidores más antiguos, pero no al contrario.
    return collect($candidates)->filter(fn ($path) => $path && is_file($path))->sort(SORT_NATURAL)->last();
}

function connect(array $config, string $database): PDO
{
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $config['host'], $config['port'], $database);

    return new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

function latestDump(string $directory): ?string
{
    $dumps = glob($directory.DIRECTORY_SEPARATOR.'*.dump') ?: [];

    usort($dumps, fn ($a, $b) => [filemtime($b), basename($b)] <=> [filemtime($a), basename($a)]);

    return $dumps[0] ?? null;
}

$connection = DB::connection();
$config = $connection->getConfig();

if (! $app->isLocal() || ! in_array($config['host'] ?? '', LOOPBACK_HOSTS, true)) {
    fwrite(STDERR, "Solo en local.\n");
    exit(1);
}

if ($connection->getDriverName() !== 'pgsql') {
    fwrite(STDERR, "La comprobación solo está preparada para PostgreSQL.\n");
    exit(1);
}

$directory = storage_path('app/private/backups-local');
$dump = latestDump($directory);

if ($dump === null) {
    fwrite(STDERR, "No hay ninguna copia .dump en {$directory}.\n");
    exit(1);
}

$binary = findPgRestore();

if ($binary === null) {
    fwrite(STDERR, "No encuentro pg_restore. Indica su carpeta en PG_DUMP_DIR.\n");
    exit(1);
}

$admin = connect($config, 'postgres');
$exists = $admin->prepare('select 1 from pg_database where datname = ?');
$exists->execute([TEST_DATABASE]);

if ($exists->fetchColumn()) {
    fwrite(STDERR, 'La base '.TEST_DATABASE." ya existe; no se toca. Bórrala a mano si es de una prueba anterior.\n");
    exit(1);
}

$admin->exec('CREATE DATABASE "'.TEST_DATABASE.'"');
$exitCode = 0;

try {
    // Se le pasa la contraseña por el entorno del proceso para que no aparezca en la salida.
    $restore = Process::timeout(RESTORE_TIMEOUT)
        ->env(['PGPASSWORD' => (string) $config['password']])
        ->run([
            $binary, '--no-password', '--exit-on-error',
            '--host='.$config['host'], '--port='.$config['port'], '--username='.$config['username'],
            '--dbname='.TEST_DATABASE, $dump,
        ]);

    if ($restore->failed()) {
        fwrite(STDERR, "pg_restore ha fallado.\n".$restore->errorOutput()."\n");
        $exitCode = 1;
    } else {
        $database = connect($config, TEST_DATABASE);
        $tables = $database->query("select table_name from information_schema.tables where table_schema = 'public' and table_type = 'BASE TABLE'")
            ->fetchAll(PDO::FETCH_COLUMN);

        echo 'Copia restaurada: '.basename($dump).' ('.number_format(filesize($dump) / 1024, 0, ',', '.')." KB)\n";
        echo 'Tablas: '.count($tables)."\n";

        foreach (REQUIRED_TABLES as $table) {
            if (in_array($table, $tables, true)) {
                $rows = $database->query('select count(*) from public."'.$table.'"')->fetchColumn();
                echo "  {$table}: {$rows} filas\n";
            } else {
                echo "  {$table}: no existe\n";
            }
        }

        $database = null;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage()."\n");
    $exitCode = 1;
} finally {
    try {
        $admin->exec('DROP DATABASE "'.TEST_DATABASE.'"');
    } catch (PDOException $exception) {
        try {
            $admin->exec('DROP DATABASE "'.TEST_DATABASE.'" WITH (FORCE)');
        } catch (PDOException $exception) {
            fwrite(STDERR, 'No se ha podido borrar '.TEST_DATABASE.': '.$exception->getMessage()."\n");
            $exitCode = 1;
        }
    }
}

exit($exitCode);
