<?php

use App\Modules\Alerts\Jobs\EvaluateAlertsJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Finder\Finder;

test('todo lo que va en cola tiene reintentos, timeout y registro de fallo', function () {
    $classes = [];

    foreach (Finder::create()->files()->in(app_path())->name('*.php') as $file) {
        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

        if (! class_exists($class) || ! is_subclass_of($class, ShouldQueue::class)) {
            continue;
        }

        $reflection = new ReflectionClass($class);
        $defaults = $reflection->getDefaultProperties();

        expect($defaults['tries'] ?? 0)->toBeGreaterThan(0, "{$class} sin reintentos");
        expect($defaults['timeout'] ?? 0)->toBeGreaterThan(0, "{$class} sin timeout");
        expect($reflection->hasMethod('failed'))->toBeTrue("{$class} sin registro de fallo");

        $classes[] = $class;
    }

    expect($classes)->not->toBeEmpty();
});

test('el margen de reintento de la cola supera el timeout mas largo de los trabajos', function () {
    $maxTimeout = 0;

    foreach (Finder::create()->files()->in(app_path())->name('*.php') as $file) {
        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

        if (! class_exists($class) || ! is_subclass_of($class, ShouldQueue::class)) {
            continue;
        }

        $timeout = (int) ((new ReflectionClass($class))->getDefaultProperties()['timeout'] ?? 0);
        $maxTimeout = max($maxTimeout, $timeout);
    }

    expect($maxTimeout)->toBeGreaterThan(0);

    foreach (config('queue.connections') as $name => $connection) {
        if (! array_key_exists('retry_after', $connection)) {
            continue;
        }

        expect($connection['retry_after'])->toBeGreaterThan($maxTimeout, "La cola {$name} reintenta antes de que termine el trabajo");
    }
});

test('un trabajo que falla deja el error en el registro', function () {
    Log::shouldReceive('error')->once()->withArgs(fn ($message, $context) => str_contains($message, 'avisos')
        && array_key_exists('error', $context));

    (new EvaluateAlertsJob)->failed(new RuntimeException('sin base'));
});
