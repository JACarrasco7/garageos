<?php

namespace Tests\Feature\Modules\Documents;

use App\Models\User;
use App\Modules\Documents\Jobs\ParseDocumentJob;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();

    $this->user = User::factory()->create(['ai_document_consent_at' => now()]);
    $this->vehicle = Vehicle::factory()
        ->for(Garage::factory()->for($this->user))
        ->create(['plate' => '1234ABC', 'vin' => 'WVWZZZ1KZAW000001']);

    $this->store = fn (array $datos, ?User $actor = null, int $apply = 1, string $tipo = 'ficha') => $this->actingAs($actor ?? $this->user)
        ->post(route('documents.read.store', $this->vehicle), [
            'tipo' => $tipo,
            'file' => UploadedFile::fake()->image('ficha.jpg', 200, 200),
            'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE),
            'apply_to_vehicle' => $apply,
        ]);
});

test('guarda la ficha revisada en disco privado y aplica los datos técnicos al coche', function () {
    $datos = [
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'version' => '1.9 TDI',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'codigo_motor' => 'BKC',
        'cilindrada_cc' => 1896,
        'cilindros' => 4,
        'potencia_kw' => 77.5,
        'cambio' => 'manual',
        'traccion' => 'fwd',
        'tara_kg' => 1325,
        'mma_kg' => 1840,
        'largo_mm' => 4204,
        'neumaticos_serie' => '205/55 R16 91V',
    ];

    $response = ($this->store)($datos);

    $document = Document::sole();

    $response->assertRedirect(route('documents.show', $document));

    expect(Document::count())->toBe(1)
        ->and($document->type)->toBe('ficha')
        ->and($document->parsed_data['origen'])->toBe('ia')
        ->and($document->parsed_data['datos']['marca'])->toBe('Volkswagen')
        ->and(Storage::disk('local')->exists($document->file_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    $specs = $this->vehicle->fresh()->specs;

    expect($specs)->not->toBeNull()
        ->and($specs->technical_variant)->toBe('1.9 TDI')
        ->and($specs->engine_code)->toBe('BKC')
        ->and($specs->engine_cc)->toBe(1896)
        ->and($specs->power_hp)->toBe(105)
        ->and($specs->kerb_weight)->toBe(1325)
        ->and($specs->gross_weight)->toBe(1840)
        ->and($specs->tire_size_standard)->toBe('205/55 R16 91V');
});

test('si el bastidor o la matrícula no coinciden guarda el documento pero no mezcla los datos con el coche', function () {
    $datos = [
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'bastidor' => 'WVWZZZ1KZAW999999',
        'matricula' => '9999ZZZ',
        'tara_kg' => 1325,
        'cilindrada_cc' => 1896,
    ];

    ($this->store)($datos)->assertRedirect();

    $document = Document::sole();

    expect($document->type)->toBe('ficha')
        ->and($document->parsed_data['origen'])->toBe('ia')
        ->and($document->parsed_data['avisos'])->toHaveCount(2)
        ->and($this->vehicle->fresh()->specs)->toBeNull();
});

test('no aplica los datos a la ficha técnica si el usuario elige no hacerlo', function () {
    ($this->store)([
        'marca' => 'Volkswagen',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'tara_kg' => 1325,
    ], null, 0)->assertRedirect();

    expect(Document::sole()->type)->toBe('ficha')
        ->and($this->vehicle->fresh()->specs)->toBeNull();
});

test('otro usuario no puede guardar un documento revisado en este coche', function () {
    $other = User::factory()->create(['ai_document_consent_at' => now()]);

    ($this->store)(['marca' => 'Seat'], $other)->assertForbidden();

    expect(Document::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('otro usuario no puede abrir el fichero privado de la ficha guardada', function () {
    ($this->store)([
        'marca' => 'Volkswagen',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
    ])->assertRedirect();

    $document = Document::sole();
    $other = User::factory()->create();

    $this->actingAs($other)
        ->get(route('documents.file', $document))
        ->assertForbidden();

    $this->actingAs($this->user)
        ->get(route('documents.file', $document))
        ->assertOk();
});

test('guarda una factura o una ITV revisada con sus fechas e importe', function () {
    ($this->store)([
        'fecha' => '2026-12-01',
        'km' => 123456,
        'taller' => 'Talleres Pérez',
        'importe' => 234.5,
        'lineas' => [['concepto' => 'Aceite', 'importe' => 120.5]],
    ], null, 1, 'factura')->assertRedirect();

    $factura = Document::where('type', 'factura')->sole();

    expect($factura->document_date->toDateString())->toBe('2026-12-01')
        ->and($factura->amount)->toBe('234.50')
        ->and($factura->km_at_time)->toBe(123456)
        ->and($factura->parsed_data['datos']['lineas'][0]['concepto'])->toBe('Aceite');

    ($this->store)([
        'fecha' => '2026-12-01',
        'km' => 150000,
        'resultado' => 'favorable',
        'defectos' => [],
        'proxima' => '2027-12-01',
    ], null, 1, 'itv')->assertRedirect();

    $itv = Document::where('type', 'itv')->sole();

    expect($itv->document_date->toDateString())->toBe('2026-12-01')
        ->and($itv->expiry_date->toDateString())->toBe('2027-12-01')
        ->and($itv->km_at_time)->toBe(150000);
});

test('un campo dudoso no se guarda sin confirmarlo', function () {
    $datos = [
        'marca' => 'Volkswagen',
        'modelo' => 'Golf',
        'bastidor' => 'WVWZZZ1KZAW000001',
        'matricula' => '1234ABC',
        'potencia_kw' => 100,
        'potencia_cv' => 200,
    ];

    ($this->store)($datos)->assertSessionHasErrors('potencia_cv');
    expect(Document::count())->toBe(0);

    $this->actingAs($this->user)
        ->post(route('documents.read.store', $this->vehicle), [
            'tipo' => 'ficha',
            'file' => UploadedFile::fake()->image('ficha.jpg', 200, 200),
            'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE),
            'apply_to_vehicle' => 0,
            'confirmar' => ['potencia_cv'],
        ])
        ->assertRedirect(route('documents.show', Document::sole()));

    expect(Document::count())->toBe(1);
});

test('un campo no valido se rechaza hasta corregirlo o vaciarlo', function () {
    ($this->store)([
        'marca' => 'Volkswagen',
        'bastidor' => '123',
        'matricula' => '1234ABC',
    ])->assertSessionHasErrors('bastidor');

    expect(Document::count())->toBe(0);

    ($this->store)([
        'marca' => 'Volkswagen',
        'bastidor' => null,
        'matricula' => '1234ABC',
    ])->assertRedirect();

    expect(Document::count())->toBe(1);
});

test('el permiso de circulacion se guarda en privado y no se manda a la IA', function () {
    Http::fake();
    Queue::fake();

    $this->actingAs($this->user)
        ->post(route('documents.store', $this->vehicle), [
            'type' => 'permiso',
            'file' => UploadedFile::fake()->image('permiso.jpg', 200, 200),
        ])
        ->assertRedirect(route('documents.vehicle.index', $this->vehicle));

    $document = Document::sole();

    expect($document->type)->toBe('permiso')
        ->and(Storage::disk('local')->exists($document->file_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    Http::assertNothingSent();
    Queue::assertNotPushed(ParseDocumentJob::class);

    $form = file_get_contents(resource_path('js/Components/DocumentForm.vue'));

    expect($form)
        ->toContain('permiso')
        ->toContain('Solo lo guardamos para que lo tengas; no lo leemos ni lo usamos');
});

test('el permiso no se ofrece en el lector con IA', function () {
    $read = file_get_contents(resource_path('js/Pages/Documents/Read.vue'));

    expect($read)->not->toContain("permiso: 'Permiso");
});
