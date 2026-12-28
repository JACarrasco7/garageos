<?php

use Illuminate\Support\Facades\File;

test('la raíz de la web no se desplaza y el contenido principal es su contenedor posicionado', function () {
    $layout = File::get(resource_path('js/layouts/WebLayout.vue'));
    preg_match('/<template>\s*<div\s+class="([^"]+)"/s', $layout, $root);
    $rootClasses = preg_split('/\s+/', trim($root[1] ?? ''));

    expect($rootClasses)->toContain('overflow-clip')
        ->not->toContain('overflow-hidden');

    $main = File::get(resource_path('js/Components/WebMainContent.vue'));
    preg_match('/<main\s+class="([^"]+)"/', $main, $mainTag);
    $mainClasses = preg_split('/\s+/', trim($mainTag[1] ?? ''));

    expect($mainClasses)->toContain('relative')
        ->toContain('overflow-y-auto');
});
