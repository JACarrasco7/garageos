<?php

use Illuminate\Support\Facades\File;

function existsWithExactCase(string $path): bool
{
    $root = rtrim(str_replace('\\', '/', base_path()), '/');
    $normalized = str_replace('\\', '/', $path);

    if (! str_starts_with($normalized, $root.'/')) {
        return false;
    }

    $current = base_path();

    foreach (explode('/', substr($normalized, strlen($root) + 1)) as $segment) {
        if ($segment === '') {
            continue;
        }

        $entries = scandir($current) ?: [];
        $matches = str_contains($segment, '*')
            ? array_values(array_intersect($entries, array_map('basename', glob($current.DIRECTORY_SEPARATOR.$segment) ?: [])))
            : (in_array($segment, $entries, true) ? [$segment] : []);

        if ($matches === []) {
            return false;
        }

        $current .= DIRECTORY_SEPARATOR.$matches[0];
    }

    return file_exists($current);
}

test('las rutas de paginas de Inertia existen en disco con las mayusculas exactas', function () {
    $paths = config('inertia.pages.paths');

    expect($paths)->toBeArray()->not->toBeEmpty();

    foreach ($paths as $path) {
        expect(existsWithExactCase($path))->toBeTrue("No existe con mayúsculas exactas: {$path}");
    }
});

test('cada pantalla de Inertia existe en disco con las mayusculas exactas', function () {
    $config = config('inertia.pages');

    $missing = collect([...File::allFiles(app_path()), ...File::allFiles(base_path('routes'))])
        ->flatMap(function ($file) {
            preg_match_all("/(?:Inertia::render|inertia|Route::inertia)\(\s*(?:'\/[^']*',\s*)?'([A-Z][\w\/]+)'/", $file->getContents(), $matches);

            return $matches[1];
        })
        ->unique()
        ->reject(function (string $page) use ($config) {
            foreach ($config['paths'] as $base) {
                foreach ($config['extensions'] as $extension) {
                    if (existsWithExactCase("{$base}/{$page}.{$extension}")) {
                        return true;
                    }
                }
            }

            return false;
        });

    expect($missing->values()->all())->toBe([]);
});

test('la comprobacion detecta una ruta con mayusculas distintas', function () {
    expect(existsWithExactCase(resource_path('js/pages')))->toBeFalse()
        ->and(existsWithExactCase(resource_path('js/Pages/Workshop/Index.vue')))->toBeTrue()
        ->and(existsWithExactCase(resource_path('js/Pages/Workshop/index.vue')))->toBeFalse()
        ->and(existsWithExactCase(resource_path('js/Pages/NoExiste.vue')))->toBeFalse();
});
