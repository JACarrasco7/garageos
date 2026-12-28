<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->source = File::get(resource_path('js/Pages/Settings/DataExport.vue'));
});

test('el botón de exportar datos usa una variante legible sin pisar el fondo con clases', function () {
    preg_match('/<Button\b(?=[^>]*@click="exportData")[^>]*>/s', $this->source, $tag);
    $button = $tag[0] ?? '';

    expect($button)->not->toBe('');

    preg_match('/\bvariant="([^"]+)"/', $button, $variantMatch);
    expect([null, 'default', 'outline'])->toContain($variantMatch[1] ?? null);

    preg_match('/\bclass="([^"]+)"/', $button, $classMatch);
    $classes = preg_split('/\s+/', trim($classMatch[1] ?? ''), -1, PREG_SPLIT_NO_EMPTY);

    foreach ($classes as $class) {
        expect($class)->not->toMatch('/^(bg|text)-/', "La clase {$class} pisa los colores de la variante");
    }
});

test('el enlace de descarga, el texto Generando y el botón de eliminar cuenta conservan el contraste', function () {
    preg_match('/<Button\b[^>]*@click="exportData"[^>]*>(.*?)<\/Button>/s', $this->source, $exportBlock);
    expect($exportBlock[1] ?? '')->toContain("exporting ? 'Generando...' : 'Exportar datos'");

    preg_match('/<a\b(?=[^>]*:href="downloadUrl")[^>]*>/s', $this->source, $downloadTag);
    preg_match('/\bclass="([^"]+)"/', $downloadTag[0] ?? '', $linkClass);
    $linkClasses = preg_split('/\s+/', trim($linkClass[1] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    expect($linkClasses)->toContain('text-primary')
        ->not->toContain('text-primary-foreground');

    preg_match('/<Button\b(?=[^>]*@click="confirmDelete")[^>]*>/s', $this->source, $deleteTag);
    expect($deleteTag[0] ?? '')->toContain('variant="destructive"');
});

test('las variantes usadas en la pantalla emparejan fondo y texto en el componente Button', function () {
    $buttonVariants = File::get(resource_path('js/Components/ui/button/index.ts'));

    preg_match('/variants:\s*\{.*?variant:\s*\{(.*?)\n\s*\},/s', $buttonVariants, $variantsBlock);

    foreach (['default' => 'primary', 'destructive' => 'destructive'] as $variant => $token) {
        preg_match("/{$variant}:\s*\"([^\"]+)\"/", $variantsBlock[1] ?? '', $classes);
        expect($classes[1] ?? '')->toContain("bg-{$token}")
            ->toContain("text-{$token}-foreground");
    }

    preg_match('/outline:\s*"([^"]+)"/', $variantsBlock[1] ?? '', $outline);
    expect($outline[1] ?? '')->toContain('bg-card')
        ->not->toContain('text-primary-foreground');
});
