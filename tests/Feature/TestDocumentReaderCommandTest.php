<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

test('documentos:probar imprime proveedor, tiempo, tokens y el JSON sin la clave', function () {
    config([
        'services.deepseek.base_url' => 'https://api.test-ai.test/v1',
        'services.deepseek.api_key' => 'doc-secret-key',
        'services.deepseek.model' => 'deepseek-flash',
        'services.document_ai.openrouter.key' => null,
        'services.document_ai.openrouter.base_url' => 'https://openrouter.test/api/v1',
        'services.document_ai.openrouter.models' => 'auto',
        'services.document_ai.admin_email' => null,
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
            ->expectsOutputToContain('Proveedor: deepseek')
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
