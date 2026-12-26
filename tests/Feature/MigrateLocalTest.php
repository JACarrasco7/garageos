<?php

use Illuminate\Support\Facades\Process;
use Spatie\Backup\Config\Config;

test('fuera del equipo local no hace nada', function () {
    Process::fake();

    $this->artisan('app:migrate-local')->assertFailed();

    Process::assertNothingRan();
});

test('la copia diaria apunta a la base de datos que se usa', function () {
    expect(config('backup.backup.source.databases'))->toBe([config('database.default')])
        ->and(fn () => app(Config::class))->not->toThrow(Throwable::class);
});
