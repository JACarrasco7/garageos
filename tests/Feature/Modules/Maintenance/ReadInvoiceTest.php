<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\DeepSeekKey;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    config([
        'services.deepseek.api_key' => 'sk-test-secret-key',
        'services.deepseek.daily_limit' => 20,
    ]);

    $this->user = User::factory()->create(['ai_invoice_consent_at' => now()]);
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 50000]);
    $this->photo = fn () => UploadedFile::fake()->image('factura.jpg', 200, 200);

    $this->fakeModel = function (array|string $data, int $status = 200) {
        $content = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);

        Http::fake([
            'api.deepseek.com/*' => Http::response([
                'choices' => [['message' => ['content' => $content]]],
            ], $status),
        ]);
    };

    $this->readInvoice = fn (?User $actor = null, ?UploadedFile $invoice = null) => $this->actingAs($actor ?? $this->user)
        ->post(
            route('maintenance.invoice.read', $this->vehicle),
            ['invoice' => $invoice ?? ($this->photo)()],
            ['Accept' => 'application/json'],
        );
});

test('lee la factura y devuelve fecha, km, coste, tipo, título y taller', function () {
    ($this->fakeModel)([
        'service_date' => '2026-12-01',
        'km_at_service' => '123456',
        'cost' => 234.5,
        'type' => 'aceite',
        'title' => '  Cambio de aceite y filtro  ',
        'workshop_name' => "  Talleres Pérez\n",
    ]);

    $response = ($this->readInvoice)();

    $response->assertOk()->assertExactJson([
        'service_date' => '2026-12-01',
        'km_at_service' => 123456,
        'cost' => 234.5,
        'type' => 'aceite',
        'title' => 'Cambio de aceite y filtro',
        'workshop_name' => 'Talleres Pérez',
    ]);

    expect($response->getContent())->not->toContain('sk-test-secret-key');
    expect(MaintenanceEntry::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);

    Http::assertSent(function ($request) {
        $userContent = $request['messages'][1]['content'] ?? [];
        $imageUrl = collect($userContent)->firstWhere('type', 'image_url')['image_url']['url'] ?? null;

        $prompt = (string) ($request['messages'][0]['content'] ?? '');

        return $request->url() === 'https://api.deepseek.com/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer sk-test-secret-key')
            && $request['model'] === 'deepseek-flash'
            && ($request['response_format']['type'] ?? null) === 'json_object'
            && ($request['thinking']['type'] ?? null) === 'disabled'
            && $request['max_tokens'] === 1024
            && str_contains($prompt, 'mayor importe')
            && str_contains($prompt, 'resuma')
            && str_starts_with((string) $imageUrl, 'data:image/jpeg;base64,');
    });
});

test('el botón solo se ofrece cuando hay clave configurada', function () {
    $this->actingAs($this->user)->get(route('maintenance.create', $this->vehicle))
        ->assertInertia(fn ($page) => $page->where('invoiceReader', true));

    config(['services.deepseek.api_key' => null]);

    $this->actingAs($this->user)->get(route('maintenance.create', $this->vehicle))
        ->assertInertia(fn ($page) => $page->where('invoiceReader', false));
});

test('la clave sale del fichero JSON si no está la variable de entorno', function () {
    $file = tempnam(sys_get_temp_dir(), 'deepseek-key-');
    file_put_contents($file, json_encode(['deepseek' => '  sk-file-key  ']));

    try {
        expect(DeepSeekKey::resolve(null, $file))->toBe('sk-file-key')
            ->and(DeepSeekKey::resolve('sk-env-key', $file))->toBe('sk-env-key')
            ->and(DeepSeekKey::resolve('', '/ruta/que-no-existe.json'))->toBeNull();

        file_put_contents($file, 'esto no es JSON');

        expect(DeepSeekKey::resolve(null, $file))->toBeNull();
    } finally {
        @unlink($file);
    }
});

test('sin clave no llama al proveedor y avisa de que no está disponible', function () {
    config(['services.deepseek.api_key' => null]);
    Http::fake();

    ($this->readInvoice)()
        ->assertStatus(503)
        ->assertJsonPath('message', 'El lector de facturas no está disponible.');

    Http::assertNothingSent();
});

test('descarta los datos que no cuadran y recorta los textos', function () {
    ($this->fakeModel)([
        'service_date' => now()->addDay()->toDateString(),
        'km_at_service' => -100,
        'cost' => 1000000000,
        'type' => 'inventado',
        'title' => '  '.str_repeat('a', 200).'  ',
        'workshop_name' => '   ',
    ]);

    ($this->readInvoice)()->assertOk()->assertJson([
        'service_date' => null,
        'km_at_service' => null,
        'cost' => null,
        'type' => null,
        'title' => str_repeat('a', 150),
        'workshop_name' => null,
    ]);
});

test('rechaza km y coste que no son positivos', function () {
    ($this->fakeModel)([
        'service_date' => now()->toDateString(),
        'km_at_service' => 0,
        'cost' => 0,
        'type' => 'aceite',
    ]);

    ($this->readInvoice)()->assertOk()->assertJson([
        'service_date' => now()->toDateString(),
        'km_at_service' => null,
        'cost' => null,
        'type' => 'aceite',
        'title' => null,
        'workshop_name' => null,
    ]);
});

test('una factura sin ningún dato válido responde con un error claro', function () {
    ($this->fakeModel)([
        'service_date' => now()->addDay()->toDateString(),
        'km_at_service' => -5,
        'cost' => -10,
        'type' => 'inventado',
        'title' => '   ',
        'workshop_name' => null,
    ]);

    ($this->readInvoice)()
        ->assertStatus(422)
        ->assertJsonPath('message', 'No se ha podido leer la factura. Prueba con otra foto o rellena los datos a mano.');
});

test('una respuesta basura del modelo no rompe y da un error claro', function () {
    ($this->fakeModel)('Esto no es una factura ni un JSON {roto');

    $response = ($this->readInvoice)();

    $response->assertStatus(422)
        ->assertJsonPath('message', 'No se ha podido leer la factura. Prueba con otra foto o rellena los datos a mano.');
    expect($response->getContent())->not->toContain('sk-test-secret-key');
});

test('si el proveedor falla la clave no aparece en la respuesta', function () {
    Http::fake([
        'api.deepseek.com/*' => Http::response([
            'error' => ['message' => 'Invalid key sk-test-secret-key'],
        ], 401),
    ]);

    $response = ($this->readInvoice)();

    $response->assertStatus(503)
        ->assertJsonPath('message', 'El lector de facturas no responde ahora mismo. Prueba de nuevo o rellena los datos a mano.');
    expect($response->getContent())->not->toContain('sk-test-secret-key');
});

test('avisa en el registro si el proveedor responde con error sin filtrar el cuerpo ni la clave', function () {
    Log::spy();

    Http::fake([
        'api.deepseek.com/*' => Http::response([
            'error' => ['message' => 'Invalid key sk-test-secret-key'],
            'usage' => ['prompt_tokens' => 900],
        ], 401),
    ]);

    ($this->readInvoice)()->assertStatus(503);

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context = []) {
        $logged = json_encode([$message, $context], JSON_UNESCAPED_UNICODE);

        return $context['status'] === 401
            && array_key_exists('finish_reason', $context)
            && $context['usage'] === ['prompt_tokens' => 900]
            && ! str_contains($logged, 'sk-test-secret-key');
    });
});

test('avisa en el registro si el modelo devuelve contenido vacío con el motivo y el consumo', function () {
    Log::spy();

    $usage = ['prompt_tokens' => 1200, 'completion_tokens' => 1024, 'total_tokens' => 2224];

    Http::fake([
        'api.deepseek.com/*' => Http::response([
            'choices' => [['message' => ['content' => ''], 'finish_reason' => 'length']],
            'usage' => $usage,
        ]),
    ]);

    ($this->readInvoice)()
        ->assertStatus(422)
        ->assertJsonPath('message', 'No se ha podido leer la factura. Prueba con otra foto o rellena los datos a mano.');

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context = []) use ($usage) {
        return $context['status'] === 200
            && $context['finish_reason'] === 'length'
            && $context['usage'] === $usage;
    });
});

test('avisa en el registro si la respuesta no es JSON y no guarda el contenido del modelo', function () {
    Log::spy();

    $content = 'Factura de Talleres Pérez con sk-test-secret-key';

    Http::fake([
        'api.deepseek.com/*' => Http::response([
            'choices' => [['message' => ['content' => $content], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 900, 'completion_tokens' => 300, 'total_tokens' => 1200],
        ]),
    ]);

    ($this->readInvoice)()->assertStatus(422);

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context = []) use ($content) {
        $logged = json_encode([$message, $context], JSON_UNESCAPED_UNICODE);

        return $context['status'] === 200
            && $context['finish_reason'] === 'stop'
            && $context['usage'] === ['prompt_tokens' => 900, 'completion_tokens' => 300, 'total_tokens' => 1200]
            && ! str_contains($logged, $content)
            && ! str_contains($logged, 'Talleres Pérez')
            && ! str_contains($logged, 'sk-test-secret-key');
    });
});

test('un usuario ajeno no puede leer la factura de este coche', function () {
    ($this->fakeModel)(['service_date' => '2026-12-01']);
    $other = User::factory()->create();

    ($this->readInvoice)($other)->assertForbidden();

    Http::assertNothingSent();
});

test('sin permiso no llama a DeepSeek y responde 403 con un mensaje claro', function () {
    $this->user->forceFill(['ai_invoice_consent_at' => null])->save();
    $this->user->refresh();
    Http::fake();

    ($this->readInvoice)()
        ->assertForbidden()
        ->assertJsonPath('message', 'Para leer la factura con IA, acepta antes el permiso.');

    Http::assertNothingSent();
});

test('retirar el permiso impide volver a leer la factura', function () {
    $this->actingAs($this->user)
        ->delete(route('ai-invoice-consent.destroy'))
        ->assertRedirect();

    expect($this->user->fresh()->ai_invoice_consent_at)->toBeNull();
    Http::fake();

    ($this->readInvoice)($this->user->fresh())
        ->assertForbidden()
        ->assertJsonPath('message', 'Para leer la factura con IA, acepta antes el permiso.');

    Http::assertNothingSent();
});

test('el límite diario por usuario corta las lecturas', function () {
    config(['services.deepseek.daily_limit' => 1]);
    ($this->fakeModel)([
        'service_date' => '2026-12-01',
        'km_at_service' => 123456,
        'cost' => 100.0,
        'type' => 'aceite',
        'title' => 'Cambio de aceite',
        'workshop_name' => null,
    ]);

    ($this->readInvoice)()->assertOk();
    ($this->readInvoice)()
        ->assertStatus(429)
        ->assertJsonPath('message', 'Has llegado al límite de lecturas de facturas de hoy. Prueba mañana o rellena los datos a mano.');

    Http::assertSentCount(1);
});

test('lee la factura aunque la ruta real del temporal no se resuelva', function () {
    ($this->fakeModel)([
        'service_date' => '2026-12-01',
        'title' => 'Cambio de aceite',
    ]);

    $temp = tempnam(sys_get_temp_dir(), 'factura-');
    imagejpeg(imagecreatetruecolor(200, 200), $temp);

    $invoice = new class($temp, 'factura.jpg', 'image/jpeg', null, true) extends UploadedFile
    {
        public function getRealPath(): string|false
        {
            return false;
        }
    };

    try {
        expect($invoice->getRealPath())->toBeFalse();

        ($this->readInvoice)(null, $invoice)
            ->assertOk()
            ->assertJsonPath('service_date', '2026-12-01')
            ->assertJsonPath('title', 'Cambio de aceite');

        Http::assertSentCount(1);
    } finally {
        @unlink($temp);
    }
});

test('el PDF no se manda al lector', function () {
    ($this->fakeModel)('{}');
    $pdf = UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf');

    ($this->readInvoice)(null, $pdf)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['invoice' => 'Solo vale una foto de la factura (jpg, png o webp). El PDF no se puede leer todavía.']);

    Http::assertNothingSent();
});
