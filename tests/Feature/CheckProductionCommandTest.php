<?php

use Illuminate\Support\Facades\Cache;

function productionConfig(): void
{
    config([
        'app.env' => 'production',
        'app.key' => 'base64:clave-de-prueba',
        'app.debug' => false,
        'app.url' => 'https://garageos.test',
        'session.secure' => true,
        'mail.default' => 'smtp',
        'mail.from.address' => 'hola@garageos.test',
        'queue.default' => 'database',
        'backup.backup.destination.disks' => ['local', 's3'],
        'services.document_ai.openrouter.key' => 'or-test',
        'services.deepseek.api_key' => null,
    ]);

    Cache::put('schedule:heartbeat', now()->timestamp, 600);
}

test('app:comprobar-produccion pasa con todo configurado', function () {
    productionConfig();

    $this->artisan('app:comprobar-produccion')->assertSuccessful();
});

test('app:comprobar-produccion dice que falta y no enseña valores secretos', function () {
    productionConfig();
    config([
        'app.debug' => true,
        'app.url' => 'http://garageos.test',
        'session.secure' => false,
        'mail.default' => 'log',
        'queue.default' => 'sync',
        'backup.backup.destination.disks' => ['local'],
        'services.document_ai.openrouter.key' => null,
        'services.deepseek.api_key' => null,
    ]);
    Cache::forget('schedule:heartbeat');

    $this->artisan('app:comprobar-produccion')
        ->expectsOutputToContain('Modo depuración: APP_DEBUG debe ser false en producción')
        ->expectsOutputToContain('HTTPS: usa APP_URL con https')
        ->expectsOutputToContain('Correo: configura el envío de correo')
        ->expectsOutputToContain('Cola: QUEUE_CONNECTION no puede ser sync')
        ->expectsOutputToContain('Programador: falta la tarea cada minuto')
        ->expectsOutputToContain('Copias: BACKUP_DISKS solo apunta a discos locales')
        ->expectsOutputToContain('Claves de IA: faltan DOC_AI_OPENROUTER_KEY o DEEPSEEK_API_KEY')
        ->doesntExpectOutputToContain('or-test')
        ->assertFailed();
});

test('app:comprobar-produccion avisa si falta un remitente real', function () {
    productionConfig();
    config(['mail.from.address' => 'hello@example.com']);

    $this->artisan('app:comprobar-produccion')
        ->expectsOutputToContain('Correo: falta el remitente')
        ->assertFailed();
});

test('app:check es un alias de app:comprobar-produccion', function () {
    productionConfig();

    $this->artisan('app:check')->assertSuccessful();
});
