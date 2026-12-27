<?php

use Illuminate\Support\Facades\File;

test('el frontend no usa las ventanas nativas del navegador', function () {
    $offenders = collect(File::allFiles(resource_path('js')))
        ->filter(fn ($file) => in_array($file->getExtension(), ['vue', 'ts'], true))
        ->filter(fn ($file) => preg_match('/window\.(?:confirm|prompt)\s*\(/', $file->getContents()))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});
