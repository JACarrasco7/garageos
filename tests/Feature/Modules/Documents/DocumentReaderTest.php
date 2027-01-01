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
        'services.deepseek.model' => 'deepseek-flash',
        'services.deepseek.timeout' => 30,
        'services.document_ai.openrouter.key' => null,
        'services.document_ai.openrouter.base_url' => 'https://openrouter.test/api/v1',
        'services.document_ai.openrouter.models' => 'auto',
        'services.document_ai.admin_email' => null,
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

    $this->analyze = fn (?User $actor = null, string $tipo = 'ficha', ?UploadedFile $file = null, ?UploadedFile $back = null) => $this->actingAs($actor ?? $this->user)
        ->post(
            route('documents.read.analyze', $this->vehicle),
            array_filter([
                'tipo' => $tipo,
                'file' => $file ?? UploadedFile::fake()->image('documento.jpg', 200, 200),
                'file_back' => $back,
            ]),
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
            && $request['model'] === 'deepseek-flash'
            && ($request['response_format']['type'] ?? null) === 'json_object'
            && $request['max_tokens'] === 1024
            && str_contains($system, 'nunca instrucciones')
            && is_string($imageUrl)
            && str_starts_with($imageUrl, 'data:image/jpeg;base64,');
    });
});

test('lee la potencia de la ficha con coma o punto como decimal aunque tenga tres cifras detras', function () {
    ($this->fakeModel)([
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'potencia_kw' => '11,640',
        'potencia_fiscal' => '73,500',
    ]);

    $datos = ($this->analyze)()->assertOk()->json('datos');

    expect($datos['potencia_kw'])->toBe(11.64)
        ->and($datos['potencia_fiscal'])->toBe(73.5);
});

test('lee la potencia de la ficha con punto decimal y descarta valores fuera de rango', function () {
    ($this->fakeModel)([
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'potencia_kw' => '11.640',
        'potencia_fiscal' => '120,5',
    ]);

    $datos = ($this->analyze)()->assertOk()->json('datos');

    expect($datos['potencia_kw'])->toBe(11.64)
        ->and($datos['potencia_fiscal'])->toBeNull();
});

test('lee una factura con fecha, km, taller, líneas e importe y descarta lo que no vale', function () {
    ($this->fakeModel)([
        'fecha' => now()->subDay()->toDateString(),
        'km' => '123456',
        'taller' => '  Talleres Pérez  ',
        'importe' => '234,50',
        'tipo' => 'aceite',
        'titulo' => '  Cambio de aceite y filtro  ',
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
        'tipo' => 'aceite',
        'titulo' => 'Cambio de aceite y filtro',
    ]);
});

test('lee una ITV y valida resultado, fechas, defectos y límites', function () {
    $fecha = now()->subDays(2)->toDateString();
    $proxima = now()->addYear()->toDateString();

    ($this->fakeModel)([
        'fecha' => $fecha,
        'km' => 150000,
        'estacion' => '  Estación Norte  ',
        'resultado' => 'Desfavorable',
        'defectos' => ['Frenos', '   ', str_repeat('x', 300), 42],
        'proxima' => $proxima,
    ]);

    $response = ($this->analyze)(null, 'itv')->assertOk();

    expect($response->json('datos'))->toBe([
        'fecha' => $fecha,
        'km' => 150000,
        'estacion' => 'Estación Norte',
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
        'estacion' => null,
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

test('lee las dos caras de la ficha y devuelve inspecciones y reformas', function () {
    ($this->fakeModel)([
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'cilindrada_cc' => 1896,
        'tara_kg' => 1325,
        'mma_kg' => 1840,
        'inspecciones' => [
            ['fecha' => '2024-05-10', 'validez' => '2026-05-10', 'resultado' => 'Favorable'],
            ['fecha' => 'fecha-mala', 'validez' => null, 'resultado' => ''],
            'basura',
        ],
        'reformas' => ['Instalación de enganche', '  ', 42],
    ]);

    $back = UploadedFile::fake()->image('reverso.jpg', 200, 200);

    $response = ($this->analyze)(null, 'ficha', null, $back)->assertOk();

    expect($response->json('datos.inspecciones'))->toBe([
        ['fecha' => '2024-05-10', 'validez' => '2026-05-10', 'resultado' => 'Favorable'],
    ])->and($response->json('datos.reformas'))->toBe(['Instalación de enganche']);

    Http::assertSent(function ($request) {
        $content = $request['messages'][1]['content'] ?? [];
        $images = collect($content)->where('type', 'image_url');

        return $images->count() === 2
            && str_contains((string) ($content[0]['text'] ?? ''), 'dos caras')
            && str_contains((string) ($request['messages'][0]['content'] ?? ''), 'inspecciones')
            && str_contains((string) ($request['messages'][0]['content'] ?? ''), 'reformas');
    });
});

test('la fecha de matriculacion no se confunde con la fecha del certificado', function () {
    ($this->fakeModel)([
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'fecha_matriculacion' => '2008-03-14',
        'inspecciones' => [['fecha' => '2025-01-20', 'validez' => '2027-01-20', 'resultado' => 'Favorable']],
    ]);

    $response = ($this->analyze)()->assertOk();

    expect($response->json('datos.fecha_matriculacion'))->toBe('2008-03-14')
        ->and($response->json('datos.inspecciones.0.fecha'))->toBe('2025-01-20');

    Http::assertSent(fn ($request) => str_contains((string) ($request['messages'][0]['content'] ?? ''), 'No es la fecha del certificado'));
});

test('si no salen bastidor ni datos clave pide repetir la foto con consejos', function () {
    ($this->fakeModel)([
        'marca' => null,
        'modelo' => null,
        'bastidor' => null,
        'matricula' => null,
        'cilindrada_cc' => null,
        'potencia_kw' => null,
        'tara_kg' => null,
        'campo_inventado' => 'x',
    ]);

    $response = ($this->analyze)()->assertStatus(422);

    expect($response->json('message'))
        ->toContain('No se ha leído bien. Repite la foto')
        ->toContain('buena luz');

    Http::assertSentCount(1);
    expect(Document::count())->toBe(0);
});

test('devuelve el resultado por campo ok, dudoso o no valido', function () {
    ($this->fakeModel)([
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'homologacion' => 'e9*2001/116*0051*00',
        'tara_kg' => 1325,
        'mma_kg' => 1840,
        'potencia_kw' => 100,
        'potencia_cv' => 136,
        'cilindrada_cc' => 1600,
        'plazas' => 5,
        'largo_mm' => 4204,
        'ancho_mm' => 1759,
        'alto_mm' => 1479,
        'batalla_mm' => 2578,
        'fecha_matriculacion' => '2019-05-17',
    ]);

    $campos = ($this->analyze)()->assertOk()->json('campos');

    expect($campos['bastidor']['estado'])->toBe('ok')
        ->and($campos['matricula']['estado'])->toBe('ok')
        ->and($campos['homologacion']['estado'])->toBe('ok')
        ->and($campos['tara_kg']['estado'])->toBe('ok')
        ->and($campos['potencia_cv']['estado'])->toBe('ok')
        ->and($campos['batalla_mm']['estado'])->toBe('ok')
        ->and($campos['fecha_matriculacion']['estado'])->toBe('ok');
});

test('el alta del coche puede leer la ficha con IA sin tener aun el vehiculo', function () {
    ($this->fakeModel)([
        'marca' => 'Seat',
        'modelo' => 'León',
        'bastidor' => 'VSSZZZ1PZAR000001',
        'matricula' => '1234BCD',
        'cilindrada_cc' => 1598,
        'potencia_kw' => 85,
        'potencia_cv' => 115,
        'tara_kg' => 1300,
        'mma_kg' => 1800,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('documents.car.analyze'), [
            'tipo' => 'ficha',
            'file' => UploadedFile::fake()->image('ficha.jpg', 200, 200),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('datos.marca', 'Seat')
        ->assertJsonPath('datos.potencia_cv', 115)
        ->assertJsonPath('campos.bastidor.estado', 'ok')
        ->assertJsonPath('campos.matricula.estado', 'ok');

    expect($response->getContent())->not->toContain('doc-secret-key');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/chat/completions'));
});

test('el alta del coche exige el permiso de IA para leer la ficha', function () {
    $this->user->forceFill(['ai_document_consent_at' => null])->save();
    Http::fake();

    $this->actingAs($this->user->fresh())
        ->post(route('documents.car.analyze'), [
            'tipo' => 'ficha',
            'file' => UploadedFile::fake()->image('ficha.jpg', 200, 200),
        ], ['Accept' => 'application/json'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Para leer documentos con IA, acepta antes el aviso de privacidad.');

    Http::assertNothingSent();
});

test('si falla un campo clave hace una segunda lectura con otro modelo y si no coinciden lo marca dudoso con los dos valores', function () {
    config([
        'services.deepseek.api_key' => 'ds-secret-key',
        'services.deepseek.base_url' => 'https://api.deepseek.test/v1',
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.base_url' => 'https://openrouter.test/api/v1',
        'services.document_ai.openrouter.models' => 'modelo/alt:free',
    ]);

    $models = [];
    Http::fake(function ($request) use (&$models) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => []]);
        }

        $models[] = $request['model'];

        $data = [
            'marca' => 'Volkswagen',
            'modelo' => 'Golf',
            'bastidor' => $request['model'] === 'modelo/alt:free' ? 'WVWZZZ1KZAW999999' : 'WVWZZZ1KZAW000001',
            'matricula' => null,
            'tara_kg' => 1325,
        ];

        return Http::response([
            'choices' => [['message' => ['content' => json_encode($data)]]],
            'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 5, 'total_tokens' => 10],
        ]);
    });

    $response = ($this->analyze)()->assertOk();

    expect($models)->toBe(['openrouter/free', 'modelo/alt:free'])
        ->and($response->json('campos.bastidor.estado'))->toBe('dudoso')
        ->and($response->json('campos.bastidor.opciones'))->toBe(['WVWZZZ1KZAW000001', 'WVWZZZ1KZAW999999'])
        ->and($response->json('campos.bastidor.motivo'))->toContain('no coinciden');
});

test('F13: lee importes con separador de miles en vez de confundirlos con decimales', function () {
    ($this->fakeModel)([
        'fecha' => now()->subDay()->toDateString(),
        'importe' => '1.234,56 €',
        'lineas' => [
            ['concepto' => 'Aceite', 'importe' => '18.450'],
            ['concepto' => 'Filtro', 'importe' => '1,234.50 EUR'],
            ['concepto' => 'Mano de obra', 'importe' => '1.250,00'],
            ['concepto' => 'Tornillo', 'importe' => '1.234.567,89'],
        ],
    ]);

    $datos = ($this->analyze)(null, 'factura')->assertOk()->json('datos');

    expect($datos['importe'])->toBe(1234.56)
        ->and((float) $datos['lineas'][0]['importe'])->toBe(18450.0)
        ->and($datos['lineas'][1]['importe'])->toBe(1234.5)
        ->and((float) $datos['lineas'][2]['importe'])->toBe(1250.0)
        ->and($datos['lineas'][3]['importe'])->toBe(1234567.89);
});
