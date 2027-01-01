<?php

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');

    $this->user = User::factory()->create();
});

it('genera y descarga una copia con sus datos y ficheros, sin los de otros', function () {
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['plate' => '1234BBB']);
    Vehicle::factory()->create(['plate' => '9999ZZZ']);
    Storage::disk('local')->put('documents/factura.pdf', 'contenido');
    $document = Document::create([
        'vehicle_id' => $vehicle->id,
        'type' => 'factura',
        'title' => '=HYPERLINK("http://malo")',
        'file_path' => 'documents/factura.pdf',
    ]);

    actingAs($this->user)
        ->get(route('data-export.export'))
        ->assertOk()
        ->assertJsonStructure(['url', 'expires_at']);

    $filename = "user-data-{$this->user->id}-".now()->format('Y-m-d').'.zip';
    $path = "exports/{$filename}";

    Storage::disk('local')->assertExists($path);

    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path($path));

    expect($zip->getFromName('coches.csv'))->toContain('1234BBB')->not->toContain('9999ZZZ')
        ->and($zip->getFromName('documentos.csv'))->toContain("'=HYPERLINK")
        ->and($zip->getFromName("documentos/{$document->id}-factura.pdf"))->toBe('contenido');

    $zip->close();

    actingAs($this->user)
        ->get(route('data-export.download', ['file' => $filename]))
        ->assertOk()
        ->assertDownload($filename);
});

it('incluye las piezas y medidas de sus coches y no las de otros', function () {
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['plate' => '1234BBB']);
    $vehicle->parts = [
        'oil_spec' => 'ACEITE-MIO',
        'oil_liters' => 5.5,
        'filter_oil' => 'FILTRO-MIO',
        'notes' => 'NOTA-MIA',
    ];
    $vehicle->save();

    $other = Vehicle::factory()->for(Garage::factory()->for(User::factory()->create()))->create(['plate' => '9999ZZZ']);
    $other->parts = ['oil_spec' => 'ACEITE-AJENO'];
    $other->save();

    actingAs($this->user)->get(route('data-export.export'))->assertOk();

    $filename = "user-data-{$this->user->id}-".now()->format('Y-m-d').'.zip';
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path("exports/{$filename}"));

    $csv = $zip->getFromName('piezas.csv');

    expect($csv)->toContain('1234BBB')
        ->toContain('ACEITE-MIO')
        ->toContain('FILTRO-MIO')
        ->toContain('NOTA-MIA')
        ->not->toContain('ACEITE-AJENO');

    $zip->close();
});

it('incluye el permiso de lectura de facturas con IA, el de documentos y sus fechas', function () {
    $this->user->forceFill([
        'ai_invoice_consent_at' => '2026-12-27 10:30:00',
        'ai_document_consent_at' => '2026-12-28 11:45:00',
    ])->save();

    actingAs($this->user)->get(route('data-export.export'))->assertOk();

    $filename = "user-data-{$this->user->id}-".now()->format('Y-m-d').'.zip';
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path("exports/{$filename}"));

    $csv = $zip->getFromName('cuenta.csv');

    expect($csv)->toContain('Lectura de facturas con IA')
        ->toContain('Lectura de documentos con IA')
        ->toContain('2026-12-27')
        ->toContain('2026-12-28');

    $zip->close();
});

it('incluye a quién sigue y no a quién no sigue ni los seguimientos de otros', function () {
    $followed = User::factory()->create(['name' => 'Alicia Seguida']);
    $notFollowed = User::factory()->create(['name' => 'Bruno No Seguido']);
    $otherUser = User::factory()->create();

    UserFollow::create(['follower_id' => $this->user->id, 'followed_id' => $followed->id]);
    UserFollow::create(['follower_id' => $notFollowed->id, 'followed_id' => $this->user->id]);
    UserFollow::create(['follower_id' => $otherUser->id, 'followed_id' => $notFollowed->id]);

    actingAs($this->user)->get(route('data-export.export'))->assertOk();

    $filename = "user-data-{$this->user->id}-".now()->format('Y-m-d').'.zip';
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path("exports/{$filename}"));

    $csv = $zip->getFromName('siguiendo.csv');

    expect($csv)->toContain('Alicia')
        ->not->toContain('Seguida')
        ->not->toContain('Bruno');

    $zip->close();
});

it('no permite descargar la copia de otro usuario', function () {
    $other = User::factory()->create();
    $filename = "user-data-{$other->id}-".now()->format('Y-m-d').'.zip';
    Storage::disk('local')->put("exports/{$filename}", 'contenido');

    actingAs($this->user)
        ->get(route('data-export.download', ['file' => $filename]))
        ->assertNotFound();
});

it('no permite descargar un fichero que no sigue el patrón exacto', function () {
    $filename = "user-data-{$this->user->id}-".now()->format('Y-m-d').'.zip';
    Storage::disk('local')->put("exports/{$filename}.bak", 'contenido');

    actingAs($this->user)
        ->get(route('data-export.download', ['file' => "{$filename}.bak"]))
        ->assertNotFound();
});

it('redirige al login si no hay sesión al exportar o descargar', function () {
    $filename = "user-data-{$this->user->id}-".now()->format('Y-m-d').'.zip';

    $this->get(route('data-export.export'))->assertRedirect(route('login'));
    $this->get(route('data-export.download', ['file' => $filename]))->assertRedirect(route('login'));
});
