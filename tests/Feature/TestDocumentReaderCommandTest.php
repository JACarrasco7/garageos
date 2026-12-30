<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

test('documentos:probar imprime proveedor, tiempo, tokens y el JSON sin la clave', function () {
    config([
        'services.doc_ai.base_url' => 'https://api.test-ai.test/v1',
        'services.doc_ai.api_key' => 'doc-secret-key',
        'services.doc_ai.model' => 'vision-model',
        'services.doc_ai.fallback.base_url' => null,
        'services.doc_ai.fallback.api_key' => null,
        'services.doc_ai.fallback.model' => null,
        'services.deepseek.api_key' => null,
    ]);

    Http::fake([
        'api.test-ai.test/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode([
                'marca' => 'Volkswagen',
                'modelo' => 'Golf',
                'bastidor' => 'WVWZZZ1KZAW000001',
                'matricula' => '1234ABC',
                'tara_kg' => 1325,
            ])], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 1200, 'completion_tokens' => 80, 'total_tokens' => 1280],
        ]),
    ]);

    $base = tempnam(sys_get_temp_dir(), 'ficha-');
    @unlink($base);
    $temp = $base.'.jpg';
    imagejpeg(imagecreatetruecolor(200, 200), $temp);

    try {
        $this->artisan('documentos:probar', ['archivo' => $temp, 'tipo' => 'ficha'])
            ->expectsOutputToContain('Proveedor: doc_ai')
            ->expectsOutputToContain('Tiempo:')
            ->expectsOutputToContain('Tokens: 1280')
            ->expectsOutputToContain('"marca": "Volkswagen"')
            ->doesntExpectOutputToContain('doc-secret-key')
            ->assertSuccessful();
    } finally {
        @unlink($temp);
    }

    Http::assertSentCount(1);
});

test('documentos:probar rechaza un tipo desconocido y un archivo que no existe', function () {
    $this->artisan('documentos:probar', ['archivo' => '/no-existe.jpg', 'tipo' => 'ficha'])
        ->expectsOutputToContain('No se puede leer el archivo indicado.')
        ->assertFailed();

    $base = tempnam(sys_get_temp_dir(), 'ficha-');
    @unlink($base);
    $temp = $base.'.jpg';
    imagejpeg(imagecreatetruecolor(200, 200), $temp);

    try {
        $this->artisan('documentos:probar', ['archivo' => $temp, 'tipo' => 'otro'])
            ->expectsOutputToContain('El tipo tiene que ser ficha, factura o itv.')
            ->assertFailed();
    } finally {
        @unlink($temp);
    }
});
