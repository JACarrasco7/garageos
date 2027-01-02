<?php

/**
 * Restaura una copia local en una base temporal vacía y comprueba que tiene los datos mínimos.
 * Acepta una copia .dump (de app:migrate-local) o el .zip de backup:run; si no se indica
 * ruta, usa la copia local más reciente. Nunca escribe en la base de la app y borra la base
 * temporal al terminar, aunque falle.
 *
 * Uso: php scripts/probar-copia.php [ruta-a-copia.dump|.zip]
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const TEST_DATABASE = 'garageos_prueba_copia';
const REQUIRED_TABLES = ['users', 'vehicles', 'maintenance_entries', 'workshops'];
const NON_EMPTY_TABLES = ['users'];
const LOOPBACK_HOSTS = ['127.0.0.1', 'localhost', '::1'];
const RESTORE_TIMEOUT = 600;
const PG_VERSION_NUM_DIVISOR = 10000;

function findPgBinary(string $name): ?string
{
    $folder = rtrim((string) config('database.connections.pgsql.dump.dump_binary_path'), '/\\');

    $configured = [
        $folder ? $folder.'/'.$name.'.exe' : null,
        $folder ? $folder.'/'.$name.'.cmd' : null,
        $folder ? $folder.'/'.$name.'.bat' : null,
        $folder ? $folder.'/'.$name : null,
    ];

    // La carpeta indicada en PG_DUMP_DIR manda sobre la búsqueda automática.
    foreach ($configured as $path) {
        if ($path && is_file($path)) {
            return $path;
        }
    }

    $installed = [
        ...(glob('C:/laragon/bin/postgresql/*/bin/'.$name.'.exe') ?: []),
        ...(glob('C:/Program Files/PostgreSQL/*/bin/'.$name.'.exe') ?: []),
        '/usr/bin/'.$name,
    ];

    return collect($installed)->filter(fn ($path) => $path && is_file($path))->sort(SORT_NATURAL)->last();
}

function pgClientMajor(string $binary): ?int
{
    $result = Process::timeout(15)->run([$binary, '--version']);

    if ($result->failed() || ! preg_match('/PostgreSQL\)\s+(\d+)/', $result->output(), $matches)) {
        return null;
    }

    return (int) $matches[1];
}

function pgServerMajor(PDO $admin): int
{
    return intdiv((int) $admin->query('show server_version_num')->fetchColumn(), PG_VERSION_NUM_DIVISOR);
}

function connect(array $config, string $database): PDO
{
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $config['host'], $config['port'], $database);

    return new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

function latestLocalBackup(): ?string
{
    $name = (string) config('backup.backup.name', 'garageos');
    $candidates = [
        ...(glob(storage_path('app/private/backups-local').DIRECTORY_SEPARATOR.'*.dump') ?: []),
        ...(glob(storage_path('app/private/'.$name).DIRECTORY_SEPARATOR.'*.zip') ?: []),
    ];

    usort($candidates, fn ($a, $b) => [filemtime($b), basename($b)] <=> [filemtime($a), basename($a)]);

    return $candidates[0] ?? null;
}

/**
 * Saca la copia SQL que guarda backup:run dentro del .zip a una carpeta temporal.
 *
 * @return array{sql: ?string, directory: ?string}
 */
function extractSqlFromZip(string $zipPath): array
{
    $zip = new ZipArchive;

    if ($zip->open($zipPath) !== true) {
        return ['sql' => null, 'directory' => null];
    }

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $entry = str_replace('\\', '/', (string) $zip->getNameIndex($index));

        if (! preg_match('#^db-dumps/[^/]+\.sql$#', $entry)) {
            continue;
        }

        $sql = $zip->getFromIndex($index);

        if ($sql === false) {
            continue;
        }

        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'garageos-copia-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($directory);
        $file = $directory.DIRECTORY_SEPARATOR.basename($entry);
        File::put($file, $sql);
        $zip->close();

        return ['sql' => $file, 'directory' => $directory];
    }

    $zip->close();

    return ['sql' => null, 'directory' => null];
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

$copy = $argv[1] ?? latestLocalBackup();

if ($copy === null || ! is_file($copy)) {
    fwrite(STDERR, 'No hay ninguna copia local (.dump o .zip)'.($copy ? " en {$copy}." : ' en storage/app/private.')."\n");
    exit(1);
}

$isZip = strtolower(pathinfo($copy, PATHINFO_EXTENSION)) === 'zip';
$tool = $isZip ? 'psql' : 'pg_restore';
$sql = null;
$extractDirectory = null;

if ($isZip) {
    $extracted = extractSqlFromZip($copy);
    $sql = $extracted['sql'];
    $extractDirectory = $extracted['directory'];

    if ($sql === null) {
        fwrite(STDERR, 'La copia zip no contiene ninguna copia de la base en db-dumps/*.sql.'."\n");
        exit(1);
    }
}

$binary = findPgBinary($tool);

if ($binary === null) {
    fwrite(STDERR, 'No encuentro '.$tool.". Indica su carpeta en PG_DUMP_DIR.\n");

    if ($extractDirectory !== null) {
        File::deleteDirectory($extractDirectory);
    }

    exit(1);
}

$admin = connect($config, 'postgres');
$clientMajor = pgClientMajor($binary);
$serverMajor = pgServerMajor($admin);

if ($clientMajor !== null && $clientMajor > $serverMajor) {
    fwrite(STDERR, "El cliente {$tool} (PostgreSQL {$clientMajor}) es más nuevo que el servidor (PostgreSQL {$serverMajor}). Usa un cliente de la misma versión mayor que el servidor o indica su carpeta en PG_DUMP_DIR.\n");

    if ($extractDirectory !== null) {
        File::deleteDirectory($extractDirectory);
    }

    exit(1);
}

$exists = $admin->prepare('select 1 from pg_database where datname = ?');
$exists->execute([TEST_DATABASE]);

if ($exists->fetchColumn()) {
    fwrite(STDERR, 'La base '.TEST_DATABASE." ya existe; no se toca. Bórrala a mano si es de una prueba anterior.\n");

    if ($extractDirectory !== null) {
        File::deleteDirectory($extractDirectory);
    }

    exit(1);
}

$admin->exec('CREATE DATABASE "'.TEST_DATABASE.'"');
$exitCode = 0;

try {
    // Se le pasa la contraseña por el entorno del proceso para que no aparezca en la salida.
    $command = $isZip
        ? [
            $binary, '--no-password', '--quiet', '-v', 'ON_ERROR_STOP=1',
            '--host='.$config['host'], '--port='.$config['port'], '--username='.$config['username'],
            '--dbname='.TEST_DATABASE, '--file='.$sql,
        ]
        : [
            $binary, '--no-password', '--exit-on-error',
            '--host='.$config['host'], '--port='.$config['port'], '--username='.$config['username'],
            '--dbname='.TEST_DATABASE, $copy,
        ];

    $restore = Process::timeout(RESTORE_TIMEOUT)
        ->env(['PGPASSWORD' => (string) $config['password']])
        ->run($command);

    if ($restore->failed()) {
        fwrite(STDERR, $tool." ha fallado.\n".$restore->errorOutput()."\n");
        $exitCode = 1;
    } else {
        $database = connect($config, TEST_DATABASE);
        $tables = $database->query("select table_name from information_schema.tables where table_schema = 'public' and table_type = 'BASE TABLE'")
            ->fetchAll(PDO::FETCH_COLUMN);

        echo 'Copia restaurada: '.basename($copy).' ('.number_format(filesize($copy) / 1024, 0, ',', '.')." KB)\n";
        echo 'Tablas: '.count($tables)."\n";

        $missing = [];
        $empty = [];

        foreach (REQUIRED_TABLES as $table) {
            if (in_array($table, $tables, true)) {
                $rows = (int) $database->query('select count(*) from public."'.$table.'"')->fetchColumn();
                echo "  {$table}: {$rows} filas\n";

                if (in_array($table, NON_EMPTY_TABLES, true) && $rows === 0) {
                    $empty[] = $table;
                }
            } else {
                echo "  {$table}: no existe\n";
                $missing[] = $table;
            }
        }

        if ($missing !== [] || $empty !== []) {
            if ($missing !== []) {
                fwrite(STDERR, 'Faltan tablas: '.implode(', ', $missing)."\n");
            }

            if ($empty !== []) {
                fwrite(STDERR, 'Tablas sin datos: '.implode(', ', $empty)."\n");
            }

            fwrite(STDERR, "La copia no tiene los datos mínimos esperados.\n");
            $exitCode = 1;
        }

        $database = null;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage()."\n");
    $exitCode = 1;
} finally {
    if ($extractDirectory !== null) {
        File::deleteDirectory($extractDirectory);
    }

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
