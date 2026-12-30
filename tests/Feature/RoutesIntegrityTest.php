<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

test('ninguna ruta apunta a un método que no existe', function () {
    $broken = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route) => $route->getActionName())
        ->filter(fn (string $action) => str_starts_with($action, 'App\\'))
        ->reject(function (string $action) {
            [$class, $method] = [...explode('@', $action), '__invoke'];

            return method_exists($class, $method);
        });

    expect($broken->values()->all())->toBe([]);
});

test('ninguna ruta tiene un nombre duplicado', function () {
    $duplicates = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route) => $route->getName())
        ->filter()
        ->countBy()
        ->filter(fn (int $count) => $count > 1);

    expect($duplicates->all())->toBe([]);
});

test('vehicles.qr apunta a la ruta pública del módulo Vehicle', function () {
    $route = Route::getRoutes()->getByName('vehicles.qr');

    expect($route)->not->toBeNull()
        ->and($route->uri())->toBe('vehicles/qr/{token}')
        ->and(route('vehicles.qr', 'abc123'))->toBe(url('/vehicles/qr/abc123'));
});

test('todas las pantallas que se piden existen', function () {
    $missing = collect([...File::allFiles(app_path()), ...File::allFiles(base_path('routes'))])
        ->flatMap(function ($file) {
            preg_match_all("/(?:Inertia::render|inertia|Route::inertia)\(\s*(?:'\/[^']*',\s*)?'([A-Z][\w\/]+)'/", $file->getContents(), $matches);

            return $matches[1];
        })
        ->unique()
        ->reject(fn (string $page) => File::exists(resource_path("js/Pages/{$page}.vue")));

    expect($missing->values()->all())->toBe([]);
});
