<?php

use Illuminate\Console\Scheduling\Schedule;

test('la configuración de copias tiene todas las notificaciones que exige el paquete', function () {
    $vendor = require base_path('vendor/spatie/laravel-backup/config/backup.php');
    $configured = config('backup.notifications.notifications');

    foreach (array_keys($vendor['notifications']['notifications']) as $notificationClass) {
        expect($configured)->toHaveKey($notificationClass)
            ->and($configured[$notificationClass])->toBeArray();
    }
});

test('las rutas incluidas en las copias existen', function () {
    $paths = config('backup.backup.source.files.include');

    expect($paths)->not->toBeEmpty();

    foreach ($paths as $path) {
        expect(is_dir($path) || is_file($path))->toBeTrue("No existe la ruta de copia: {$path}");
    }
});

test('la copia, la limpieza y la vigilancia están programadas cada día', function () {
    $commands = collect(app(Schedule::class)->events())
        ->map(fn ($event) => (string) $event->command)
        ->implode("\n");

    expect($commands)->toContain('backup:run')
        ->toContain('backup:clean')
        ->toContain('backup:monitor');
});

test('sin contraseña de archivo la copia no intenta cifrar', function () {
    $originalEnv = $_ENV['BACKUP_ARCHIVE_PASSWORD'] ?? null;
    $originalServer = $_SERVER['BACKUP_ARCHIVE_PASSWORD'] ?? null;
    $originalGetenv = getenv('BACKUP_ARCHIVE_PASSWORD');

    $_ENV['BACKUP_ARCHIVE_PASSWORD'] = '';
    $_SERVER['BACKUP_ARCHIVE_PASSWORD'] = '';
    putenv('BACKUP_ARCHIVE_PASSWORD=');

    try {
        $config = require config_path('backup.php');

        expect($config['backup']['password'])->toBeNull()
            ->and($config['backup']['encryption'])->toBe('default')
            ->and($config['backup']['destination']['compression_method'])->toBe(ZipArchive::CM_DEFAULT)
            ->and($config['backup']['destination']['compression_level'])->toBe(9);
    } finally {
        if ($originalEnv === null) {
            unset($_ENV['BACKUP_ARCHIVE_PASSWORD']);
        } else {
            $_ENV['BACKUP_ARCHIVE_PASSWORD'] = $originalEnv;
        }

        if ($originalServer === null) {
            unset($_SERVER['BACKUP_ARCHIVE_PASSWORD']);
        } else {
            $_SERVER['BACKUP_ARCHIVE_PASSWORD'] = $originalServer;
        }

        $originalGetenv === false
            ? putenv('BACKUP_ARCHIVE_PASSWORD')
            : putenv('BACKUP_ARCHIVE_PASSWORD='.$originalGetenv);
    }
});
