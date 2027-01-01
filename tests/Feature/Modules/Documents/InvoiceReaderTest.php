<?php

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Cache::flush();
    Storage::fake('local');
    Storage::fake('public');
    config([
        'services.deepseek.base_url' => 'https://api.test-ai.test/v1',
        'services.deepseek.api_key' => 'sk-factura-secreta',
        'services.deepseek.model' => 'deepseek-flash',
        'services.document_ai.openrouter.key' => null,
        'services.document_ai.openrouter.base_url' => 'https://openrouter.test/api/v1',
        'services.document_ai.openrouter.models' => 'auto',
        'services.document_ai.admin_email' => null,
        'services.document_ai.daily_limit_per_user' => 20,
        'services.document_ai.daily_limit' => 60,
    ]);

    $this->user = User::factory()->create(['ai_document_consent_at' => now()]);
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create();

    $this->fakeModel = function (array|string $data) {
        $content = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);

        Http::fake([
            'api.test-ai.test/*' => Http::response([
                'choices' => [['message' => ['content' => $content]]],
                'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 50, 'total_tokens' => 150],
            ]),
        ]);
    };

    $this->readInvoice = fn (?User $actor = null, ?UploadedFile $file = null) => $this->actingAs($actor ?? $this->user)
        ->post(
            route('documents.read.analyze', $this->vehicle),
            ['tipo' => 'factura', 'file' => $file ?? UploadedFile::fake()->image('factura.jpg', 200, 200)],
            ['Accept' => 'application/json'],
        );
});

test('la factura se lee por el único camino (Documentos) con los mismos datos que rellena el formulario', function () {
    ($this->fakeModel)([
        'fecha' => now()->subDay()->toDateString(),
        'km' => '123456',
        'taller' => '  Talleres Pérez  ',
        'importe' => '234,50',
        'tipo' => 'aceite',
        'titulo' => '  Cambio de aceite y filtro  ',
        'lineas' => [['concepto' => 'Aceite', 'importe' => '120,50']],
    ]);

    $response = ($this->readInvoice)()->assertOk();

    expect($response->json('datos'))->toMatchArray([
        'fecha' => now()->subDay()->toDateString(),
        'km' => 123456,
        'taller' => 'Talleres Pérez',
        'importe' => 234.5,
        'tipo' => 'aceite',
        'titulo' => 'Cambio de aceite y filtro',
    ])->and($response->getContent())->not->toContain('sk-factura-secreta');

    expect(Document::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('solo queda un permiso de IA y un camino de lectura de facturas', function () {
    expect(Route::has('maintenance.invoice.read'))->toBeFalse()
        ->and(Route::has('ai-invoice-consent.store'))->toBeFalse()
        ->and(Route::has('ai-invoice-consent.destroy'))->toBeFalse()
        ->and(Route::has('ai-document-consent.store'))->toBeTrue()
        ->and(Route::has('documents.read.analyze'))->toBeTrue();

    $form = file_get_contents(resource_path('js/Components/MaintenanceForm.vue'));

    expect($form)
        ->toContain("route('documents.read.analyze'")
        ->toContain("route('ai-document-consent.store')")
        ->toContain('page.props.documentReader')
        ->toContain('page.props.aiDocumentConsentAt')
        ->not->toContain('maintenance.invoice.read')
        ->not->toContain('ai-invoice-consent')
        ->not->toContain('page.props.invoiceReader');
});

test('el botón de leer la factura sigue el lector de documentos y su permiso', function () {
    config(['services.deepseek.api_key' => null]);

    actingAs($this->user)->get(route('maintenance.create', $this->vehicle))
        ->assertInertia(fn ($page) => $page->where('documentReader', false));

    config(['services.deepseek.api_key' => 'sk-factura-secreta']);

    actingAs($this->user)->get(route('maintenance.create', $this->vehicle))
        ->assertInertia(fn ($page) => $page->where('documentReader', true));
});

test('sin el permiso de documentos no se lee la factura', function () {
    $this->user->forceFill(['ai_document_consent_at' => null])->save();
    Http::fake();

    ($this->readInvoice)($this->user->fresh())
        ->assertForbidden()
        ->assertJsonPath('message', 'Para leer documentos con IA, acepta antes el aviso de privacidad.');

    Http::assertNothingSent();
});

test('el permiso antiguo de facturas no da acceso al lector de documentos', function () {
    $oldConsent = User::factory()->create();
    $oldConsent->forceFill(['ai_invoice_consent_at' => now(), 'ai_document_consent_at' => null])->save();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($oldConsent))->create();
    Http::fake();

    actingAs($oldConsent)
        ->post(
            route('documents.read.analyze', $vehicle),
            ['tipo' => 'factura', 'file' => UploadedFile::fake()->image('factura.jpg', 200, 200)],
            ['Accept' => 'application/json'],
        )
        ->assertForbidden()
        ->assertJsonPath('message', 'Para leer documentos con IA, acepta antes el aviso de privacidad.');

    Http::assertNothingSent();
});

test('un usuario ajeno no puede leer la factura de este coche', function () {
    ($this->fakeModel)(['fecha' => now()->toDateString()]);

    ($this->readInvoice)(User::factory()->create(['ai_document_consent_at' => now()]))->assertForbidden();

    Http::assertNothingSent();
});

test('sin clave configurada da un error claro y no llama a ningún proveedor', function () {
    config(['services.deepseek.api_key' => null]);
    Http::fake();

    ($this->readInvoice)()
        ->assertStatus(503)
        ->assertJsonPath('message', 'El lector de facturas no está disponible.');

    Http::assertNothingSent();
});

test('el tope diario de coste corta las lecturas de facturas', function () {
    config(['services.document_ai.daily_limit_per_user' => 1]);
    ($this->fakeModel)([
        'fecha' => now()->subDay()->toDateString(),
        'tipo' => 'aceite',
        'titulo' => 'Cambio de aceite',
    ]);

    ($this->readInvoice)()->assertOk();
    ($this->readInvoice)()
        ->assertStatus(429)
        ->assertJsonPath('message', 'Has llegado al límite de lecturas de documentos de hoy. Prueba mañana o rellena los datos a mano.');

    Http::assertSentCount(1);
});
