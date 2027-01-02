<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

function copiaPgBinary(string $name): ?string
{
    $folder = rtrim((string) config('database.connections.pgsql.dump.dump_binary_path'), '/\\');

    $candidates = [
        $folder ? $folder.'/'.$name.'.exe' : null,
        $folder ? $folder.'/'.$name : null,
        ...(glob('C:/laragon/bin/postgresql/*/bin/'.$name.'.exe') ?: []),
        ...(glob('C:/Program Files/PostgreSQL/*/bin/'.$name.'.exe') ?: []),
        '/usr/bin/'.$name,
    ];

    return collect($candidates)->filter(fn ($path) => $path && is_file($path))->sort(SORT_NATURAL)->last();
}

function copiaPgAdmin(): PDO
{
    $config = config('database.connections.pgsql');

    return new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=postgres', $config['host'], $config['port']),
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
}

function copiaDropDatabase(PDO $admin, string $name): void
{
    try {
        $admin->exec('DROP DATABASE "'.$name.'" WITH (FORCE)');
    } catch (PDOException) {
        // La base ya no existe y no hay nada que limpiar.
    }
}

/**
 * Solo se puede probar la restauración real con PostgreSQL local y las herramientas instaladas.
 */
function copiaRequirePg(object $test): array
{
    $binaries = [
        'pg_dump' => copiaPgBinary('pg_dump'),
        'pg_restore' => copiaPgBinary('pg_restore'),
        'psql' => copiaPgBinary('psql'),
    ];

    if (DB::connection()->getDriverName() !== 'pgsql' || collect($binaries)->contains(null)) {
        $test->markTestSkipped('La restauración real solo se prueba contra PostgreSQL local con pg_dump, pg_restore y psql.');
    }

    return $binaries;
}

/**
 * Crea una base de origen con las tablas mínimas que comprueba el script de restauración.
 *
 * @param  array<int, string>|null  $tables
 */
function copiaSeedSource(string $database, ?array $tables = null, bool $withData = true): void
{
    $config = config('database.connections.pgsql');
    $pdo = new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=%s', $config['host'], $config['port'], $database),
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );

    $tables ??= ['users', 'vehicles', 'maintenance_entries', 'workshops'];
    $schema = [
        'users' => 'create table users (id serial primary key, email text not null)',
        'vehicles' => 'create table vehicles (id serial primary key, plate text)',
        'maintenance_entries' => 'create table maintenance_entries (id serial primary key, title text)',
        'workshops' => 'create table workshops (id serial primary key, name text)',
    ];

    foreach ($tables as $table) {
        $pdo->exec($schema[$table]);
    }

    if (! $withData) {
        return;
    }

    if (in_array('users', $tables, true)) {
        $pdo->exec("insert into users (email) values ('copia@example.com')");
    }

    if (in_array('vehicles', $tables, true)) {
        $pdo->exec("insert into vehicles (plate) values ('1234ABC')");
    }

    if (in_array('maintenance_entries', $tables, true)) {
        $pdo->exec("insert into maintenance_entries (title) values ('Cambio de aceite')");
    }

    if (in_array('workshops', $tables, true)) {
        $pdo->exec("insert into workshops (name) values ('Taller de prueba')");
    }
}

function copiaDumpDatabase(string $binary, string $database, string $file, string $format): void
{
    $config = config('database.connections.pgsql');

    $result = Process::timeout(60)
        ->env(['PGPASSWORD' => (string) $config['password']])
        ->run([
            $binary, '--format='.$format, '--no-password',
            '--host='.$config['host'], '--port='.$config['port'], '--username='.$config['username'],
            '--file='.$file, $database,
        ]);

    expect($result->successful())->toBeTrue('No se ha podido generar la copia de prueba: '.$result->errorOutput());
}

function copiaZipBackup(string $sqlFile, string $zipFile): void
{
    $zip = new ZipArchive;
    expect($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFile($sqlFile, 'db-dumps/postgresql-garageos.sql');
    $zip->close();
}

function copiaFakePgClient(string $directory, string $tool, string $version): void
{
    $output = "{$tool} (PostgreSQL) {$version}";

    if (PHP_OS_FAMILY === 'Windows') {
        File::put($directory.DIRECTORY_SEPARATOR.$tool.'.cmd', "@echo off\r\necho {$output}\r\n");

        return;
    }

    $path = $directory.DIRECTORY_SEPARATOR.$tool;
    File::put($path, "#!/bin/sh\necho \"{$output}\"\n");
    chmod($path, 0755);
}

test('la prueba de restauración no hace nada fuera del equipo local', function () {
    $result = Process::path(base_path())
        ->env(['APP_ENV' => 'testing'])
        ->run([PHP_BINARY, 'scripts/probar-copia.php']);

    expect($result->failed())->toBeTrue()
        ->and($result->errorOutput())->toContain('Solo en local.');
});

test('restaura una copia .dump en una base vacía y comprueba que tiene datos', function () {
    $binaries = copiaRequirePg($this);
    $admin = copiaPgAdmin();
    $source = 'garageos_prueba_origen_'.bin2hex(random_bytes(4));
    $workdir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'garageos-copia-test-'.bin2hex(random_bytes(4));

    File::ensureDirectoryExists($workdir);
    copiaDropDatabase($admin, 'garageos_prueba_copia');
    $admin->exec('CREATE DATABASE "'.$source.'"');

    try {
        copiaSeedSource($source);
        $dump = $workdir.DIRECTORY_SEPARATOR.'copia.dump';
        copiaDumpDatabase($binaries['pg_dump'], $source, $dump, 'custom');

        $result = Process::path(base_path())
            ->timeout(120)
            ->env(['APP_ENV' => 'local'])
            ->run([PHP_BINARY, 'scripts/probar-copia.php', $dump]);

        expect($result->successful())->toBeTrue($result->errorOutput())
            ->and($result->output())->toContain('Copia restaurada: copia.dump')
            ->and($result->output())->toContain('users: 1 filas')
            ->and($result->output())->toContain('vehicles: 1 filas')
            ->and($result->output())->toContain('maintenance_entries: 1 filas')
            ->and($result->output())->toContain('workshops: 1 filas');
    } finally {
        copiaDropDatabase($admin, $source);
        copiaDropDatabase($admin, 'garageos_prueba_copia');
        File::deleteDirectory($workdir);
    }
});

test('restaura una copia .zip de backup:run en una base vacía y comprueba que tiene datos', function () {
    $binaries = copiaRequirePg($this);
    $admin = copiaPgAdmin();
    $source = 'garageos_prueba_origen_'.bin2hex(random_bytes(4));
    $workdir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'garageos-copia-test-'.bin2hex(random_bytes(4));

    File::ensureDirectoryExists($workdir);
    copiaDropDatabase($admin, 'garageos_prueba_copia');
    $admin->exec('CREATE DATABASE "'.$source.'"');

    try {
        copiaSeedSource($source);
        $sql = $workdir.DIRECTORY_SEPARATOR.'database.sql';
        $zip = $workdir.DIRECTORY_SEPARATOR.'copia.zip';
        copiaDumpDatabase($binaries['pg_dump'], $source, $sql, 'plain');
        copiaZipBackup($sql, $zip);

        $result = Process::path(base_path())
            ->timeout(120)
            ->env(['APP_ENV' => 'local'])
            ->run([PHP_BINARY, 'scripts/probar-copia.php', $zip]);

        expect($result->successful())->toBeTrue($result->errorOutput())
            ->and($result->output())->toContain('Copia restaurada: copia.zip')
            ->and($result->output())->toContain('users: 1 filas');
    } finally {
        copiaDropDatabase($admin, $source);
        copiaDropDatabase($admin, 'garageos_prueba_copia');
        File::deleteDirectory($workdir);
    }
});

test('rechaza una copia sin datos o sin las tablas principales', function () {
    $binaries = copiaRequirePg($this);
    $admin = copiaPgAdmin();
    $source = 'garageos_prueba_origen_'.bin2hex(random_bytes(4));
    $workdir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'garageos-copia-test-'.bin2hex(random_bytes(4));

    File::ensureDirectoryExists($workdir);
    copiaDropDatabase($admin, 'garageos_prueba_copia');
    $admin->exec('CREATE DATABASE "'.$source.'"');

    try {
        copiaSeedSource($source, withData: false);
        $emptyDump = $workdir.DIRECTORY_SEPARATOR.'vacia.dump';
        copiaDumpDatabase($binaries['pg_dump'], $source, $emptyDump, 'custom');

        $empty = Process::path(base_path())
            ->timeout(120)
            ->env(['APP_ENV' => 'local'])
            ->run([PHP_BINARY, 'scripts/probar-copia.php', $emptyDump]);

        expect($empty->failed())->toBeTrue()
            ->and($empty->errorOutput())->toContain('Tablas sin datos: users');

        copiaDropDatabase($admin, $source);
        $source = 'garageos_prueba_origen_'.bin2hex(random_bytes(4));
        $admin->exec('CREATE DATABASE "'.$source.'"');
        copiaSeedSource($source, tables: ['users']);
        $incompleteDump = $workdir.DIRECTORY_SEPARATOR.'incompleta.dump';
        copiaDumpDatabase($binaries['pg_dump'], $source, $incompleteDump, 'custom');

        $incomplete = Process::path(base_path())
            ->timeout(120)
            ->env(['APP_ENV' => 'local'])
            ->run([PHP_BINARY, 'scripts/probar-copia.php', $incompleteDump]);

        expect($incomplete->failed())->toBeTrue()
            ->and($incomplete->errorOutput())->toContain('Faltan tablas: vehicles, maintenance_entries, workshops');
    } finally {
        copiaDropDatabase($admin, $source);
        copiaDropDatabase($admin, 'garageos_prueba_copia');
        File::deleteDirectory($workdir);
    }
});

test('avisa con un error claro si el cliente de PostgreSQL es más nuevo que el servidor', function (string $formato, string $herramienta) {
    copiaRequirePg($this);
    $serverMajor = intdiv((int) DB::connection()->selectOne("select current_setting('server_version_num') as version")->version, 10000);
    $clientMajor = $serverMajor + 1;
    $workdir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'garageos-copia-test-'.bin2hex(random_bytes(4));
    $fakeBin = $workdir.DIRECTORY_SEPARATOR.'bin';

    File::ensureDirectoryExists($fakeBin);
    copiaFakePgClient($fakeBin, $herramienta, $clientMajor.'.0');

    try {
        if ($formato === 'zip') {
            $sql = $workdir.DIRECTORY_SEPARATOR.'database.sql';
            File::put($sql, 'select 1;');
            $copy = $workdir.DIRECTORY_SEPARATOR.'copia.zip';
            copiaZipBackup($sql, $copy);
        } else {
            $copy = $workdir.DIRECTORY_SEPARATOR.'copia.dump';
            File::put($copy, 'copia falsa');
        }

        $result = Process::path(base_path())
            ->timeout(60)
            ->env(['APP_ENV' => 'local', 'PG_DUMP_DIR' => $fakeBin])
            ->run([PHP_BINARY, 'scripts/probar-copia.php', $copy]);

        expect($result->failed())->toBeTrue()
            ->and($result->errorOutput())->toContain("El cliente {$herramienta} (PostgreSQL {$clientMajor}) es más nuevo que el servidor (PostgreSQL {$serverMajor})")
            ->and($result->output())->not->toContain('Copia restaurada')
            ->and(copiaPgAdmin()->query("select 1 from pg_database where datname = 'garageos_prueba_copia'")->fetchColumn())->toBeFalse();
    } finally {
        File::deleteDirectory($workdir);
    }
})->with([
    'copia .dump con pg_restore' => ['dump', 'pg_restore'],
    'copia .zip con psql' => ['zip', 'psql'],
]);
