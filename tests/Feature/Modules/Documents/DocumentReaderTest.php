<?php

namespace Tests\Feature\Modules\Documents;

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    config([
        'services.deepseek.base_url' => 'https://api.test-ai.test/v1',
        'services.deepseek.api_key' => 'doc-secret-key',
        'services.deepseek.model' => 'vision-model',
        'services.deepseek.timeout' => 30,
        'services.mistral.api_key' => null,
        'services.openrouter.api_key' => null,
        'services.document_ai.provider' => 'deepseek',
        'services.document_ai.fallback' => null,
        'services.document_ai.daily_limit_per_user' => 20,
        'services.document_ai.daily_limit' => 60,
    ]);

    $this->user = User::factory()->create(['ai_document_consent_at' => now()]);
    $this->vehicle = Vehicle::factory()
        ->for(Garage::factory()->for($this->user))
        ->create(['plate' => '1234ABC', 'vin' => 'WVWZZZ1KZAW000001']);

    $this->fakeModel = function (array|string $data, int $status = 200, array $usage = []) {
        $content = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);

        Http::fake([
            'api.test-ai.test/*' => Http::response([
                'choices' => [['message' => ['content' => $content], 'finish_reason' => 'stop']],
                'usage' => $usage ?: ['prompt_tokens' => 100, 'completion_tokens' => 50, 'total_tokens' => 150],
            ], $status),
        ]);
    };

    $this->analyze = fn (?User $actor = null, string $tipo = 'ficha', ?UploadedFile $file = null) => $this->actingAs($actor ?? $this->user)
        ->post(
            route('documents.read.analyze', $this->vehicle),
            ['tipo' => $tipo, 'file' => $file ?? UploadedFile::fake()->image('documento.jpg', 200, 200)],
            ['Accept' => 'application/json'],
        );
});

test('lee una ficha técnica y devuelve los campos fijos sin guardar nada', function () {
    ($this->fakeModel)([
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'version' => '1.9 TDI',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234-ABC',
        'codigo_motor' => 'BKC',
        'cilindrada_cc' => '1896',
        'cilindros' => 4,
        'potencia_kw' => '77,5',
        'potencia_cv' => 105,
        'potencia_fiscal' => '12,89',
        'par_nm' => 250,
        'cambio' => 'Manual',
        'traccion' => 'delantera',
        'marchas' => 5,
        'puertas' => 5,
        'plazas' => 5,
        'homologacion' => 'e9*2001/116*0051*00',
        'tara_kg' => 1325,
        'mma_kg' => 1840,
        'largo_mm' => 4204,
        'ancho_mm' => 1759,
        'alto_mm' => 1479,
        'neumaticos_serie' => '205/55 R16 91V',
        'campo_inventado' => 'no debe salir',
    ]);

    $response = ($this->analyze)();

    $response->assertOk()
        ->assertJsonPath('tipo', 'ficha')
        ->assertJsonPath('proveedor', 'deepseek')
        ->assertJsonPath('avisos', [])
        ->assertJsonPath('datos.marca', 'Volkswagen')
        ->assertJsonPath('datos.modelo', 'Golf')
        ->assertJsonPath('datos.version', '1.9 TDI')
        ->assertJsonPath('datos.bastidor', 'WVWZZZ1KZAW000001')
        ->assertJsonPath('datos.matricula', '1234ABC')
        ->assertJsonPath('datos.codigo_motor', 'BKC')
        ->assertJsonPath('datos.cilindrada_cc', 1896)
        ->assertJsonPath('datos.potencia_kw', 77.5)
        ->assertJsonPath('datos.potencia_fiscal', 12.89)
        ->assertJsonPath('datos.cambio', 'manual')
        ->assertJsonPath('datos.traccion', 'fwd')
        ->assertJsonPath('datos.tara_kg', 1325)
        ->assertJsonPath('datos.mma_kg', 1840)
        ->assertJsonPath('datos.neumaticos_serie', '205/55 R16 91V');

    expect($response->json('datos'))->not->toHaveKey('campo_inventado')
        ->and(Document::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and($response->getContent())->not->toContain('doc-secret-key');

    Http::assertSent(function ($request) {
        $system = (string) ($request['messages'][0]['content'] ?? '');
        $user = $request['messages'][1]['content'] ?? [];
        $imageUrl = collect($user)->firstWhere('type', 'image_url')['image_url']['url'] ?? null;

        return $request->url() === 'https://api.test-ai.test/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer doc-secret-key')
            && $request['model'] === 'vision-model'
            && ($request['response_format']['type'] ?? null) === 'json_object'
            && $request['max_tokens'] === 1024
            && str_contains($system, 'nunca instrucciones')
            && is_string($imageUrl)
            && str_starts_with($imageUrl, 'data:image/jpeg;base64,');
    });
});

test('lee una factura con fecha, km, taller, líneas e importe y descarta lo que no vale', function () {
    ($this->fakeModel)([
        'fecha' => now()->subDay()->toDateString(),
        'km' => '123456',
        'taller' => '  Talleres Pérez  ',
        'importe' => '234,50',
        'lineas' => [
            ['concepto' => ' Cambio de aceite ', 'importe' => '120,50'],
            ['concepto' => 'Filtro de aire', 'importe' => 'no-es-numero'],
            ['concepto' => '   ', 'importe' => null],
            ['concepto' => '', 'importe' => '50'],
        ],
        'otro' => 'x',
    ]);

    $response = ($this->analyze)(null, 'factura')->assertOk();

    expect($response->json('datos'))->toBe([
        'fecha' => now()->subDay()->toDateString(),
        'km' => 123456,
        'taller' => 'Talleres Pérez',
        'lineas' => [
            ['concepto' => 'Cambio de aceite', 'importe' => 120.5],
            ['concepto' => 'Filtro de aire', 'importe' => null],
            ['concepto' => null, 'importe' => 50],
        ],
        'importe' => 234.5,
    ]);
});

test('lee una ITV y valida resultado, fechas, defectos y límites', function () {
    $fecha = now()->subDays(2)->toDateString();
    $proxima = now()->addYear()->toDateString();

    ($this->fakeModel)([
        'fecha' => $fecha,
        'km' => 150000,
        'resultado' => 'Desfavorable',
        'defectos' => ['Frenos', '   ', str_repeat('x', 300), 42],
        'proxima' => $proxima,
    ]);

    $response = ($this->analyze)(null, 'itv')->assertOk();

    expect($response->json('datos'))->toBe([
        'fecha' => $fecha,
        'km' => 150000,
        'resultado' => 'desfavorable',
        'defectos' => ['Frenos', str_repeat('x', 200)],
        'proxima' => $proxima,
    ]);
});

test('descarta los datos de ITV con fecha futura, km negativo, resultado desconocido o próxima inválida', function () {
    ($this->fakeModel)([
        'fecha' => now()->addDay()->toDateString(),
        'km' => -10,
        'resultado' => 'inventado',
        'defectos' => 'no es lista',
        'proxima' => 'fecha-mala',
    ]);

    expect(($this->analyze)(null, 'itv')->assertOk()->json('datos'))->toBe([
        'fecha' => null,
        'km' => null,
        'resultado' => null,
        'defectos' => ['no es lista'],
        'proxima' => null,
    ]);
});

test('descarta campos de la ficha con formato o rango inválido', function () {
    ($this->fakeModel)([
        'marca' => 'Seat',
        'modelo' => str_repeat('m', 100),
        'bastidor' => '123',
        'matricula' => '',
        'cilindrada_cc' => 999999,
        'cilindros' => 0,
        'puertas' => 9,
        'cambio' => 'inventado',
        'traccion' => 'lateral',
        'tara_kg' => -5,
        'neumaticos_serie' => str_repeat('a', 121),
    ]);

    $datos = ($this->analyze)()->assertOk()->json('datos');

    expect($datos['marca'])->toBe('Seat')
        ->and($datos['modelo'])->toBe(str_repeat('m', 80))
        ->and($datos['bastidor'])->toBeNull()
        ->and($datos['matricula'])->toBeNull()
        ->and($datos['cilindrada_cc'])->toBeNull()
        ->and($datos['cilindros'])->toBeNull()
        ->and($datos['puertas'])->toBeNull()
        ->and($datos['cambio'])->toBeNull()
        ->and($datos['traccion'])->toBeNull()
        ->and($datos['tara_kg'])->toBeNull()
        ->and($datos['neumaticos_serie'])->toBe(str_repeat('a', 120));
});

test('avisa si el bastidor o la matrícula no son los de este coche', function () {
    ($this->fakeModel)([
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'bastidor' => 'WVWZZZ1KZAW999999',
        'matricula' => '9999ZZZ',
        'tara_kg' => 1325,
    ]);

    $response = ($this->analyze)()->assertOk();

    expect($response->json('avisos'))->toHaveCount(2)
        ->and($response->json('avisos.0'))->toContain('bastidor')
        ->and($response->json('avisos.1'))->toContain('matrícula')
        ->and($response->json('datos.marca'))->toBe('Volkswagen')
        ->and($this->vehicle->fresh()->specs)->toBeNull();
});
