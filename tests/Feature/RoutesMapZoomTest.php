<?php

use Illuminate\Support\Facades\File;

test('el mapa general de rutas no se acerca más que al zoom 9', function () {
    $source = File::get(resource_path('js/Components/RoutesMap.vue'));

    preg_match('/const\s+OVERVIEW_MAX_ZOOM\s*=\s*(\d+)/', $source, $constant);
    preg_match('/fitBounds\([^;]*maxZoom:\s*OVERVIEW_MAX_ZOOM/', $source, $fit);

    expect($constant)->not->toBeEmpty();
    expect((int) $constant[1])->toBeGreaterThan(0)->toBeLessThanOrEqual(9);
    expect($fit)->not->toBeEmpty();
});
