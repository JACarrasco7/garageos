<?php

use App\Providers\AppServiceProvider;
use App\Support\BackupAudit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

function backupAuditWarnings(): array
{
    return BackupAudit::warnings(['local'], null);
}

test('en producción cada aviso de copias sale una sola vez al día', function () {
    config(['backup.backup.destination.disks' => ['local'], 'backup.backup.password' => null]);
    Log::spy();
    $this->app['env'] = 'production';

    $provider = new AppServiceProvider($this->app);
    $provider->boot();
    $provider->boot();

    foreach (backupAuditWarnings() as $warning) {
        Log::shouldHaveReceived('warning')->with($warning)->once();
    }
});

test('al día siguiente el aviso de copias vuelve a salir', function () {
    config(['backup.backup.destination.disks' => ['local'], 'backup.backup.password' => null]);
    Log::spy();
    $this->app['env'] = 'production';

    $provider = new AppServiceProvider($this->app);
    $provider->boot();
    $this->travel(1)->days();
    $provider->boot();

    foreach (backupAuditWarnings() as $warning) {
        Log::shouldHaveReceived('warning')->with($warning)->twice();
    }
});

test('sin caché disponible el arranque en producción no lanza y el aviso sale igual', function () {
    config(['backup.backup.destination.disks' => ['local'], 'backup.backup.password' => null]);
    Log::spy();
    $this->app['env'] = 'production';
    Cache::shouldReceive('add')->andThrow(new RuntimeException('La tabla de caché no existe'));

    $provider = new AppServiceProvider($this->app);

    expect(fn () => $provider->boot())->not->toThrow(Throwable::class);

    foreach (backupAuditWarnings() as $warning) {
        Log::shouldHaveReceived('warning')->with($warning)->once();
    }
});
