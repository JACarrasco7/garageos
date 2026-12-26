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
