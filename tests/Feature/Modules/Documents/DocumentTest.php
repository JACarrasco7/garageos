<?php

namespace Tests\Feature\Modules\Documents;

use App\Models\User;
use App\Modules\Documents\Actions\UploadDocumentAction;
use App\Modules\Documents\Jobs\ParseDocumentJob;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();

    $this->user = User::factory()->create();
    $this->garage = Garage::factory()->create(['user_id' => $this->user->id]);
    $this->vehicle = Vehicle::factory()->create(['garage_id' => $this->garage->id]);

    $this->makeDocument = function (array $overrides = []) {
        $path = "documents/{$this->vehicle->id}/prueba.pdf";
        Storage::disk('local')->put($path, 'contenido');

        return Document::create(array_merge([
            'vehicle_id' => $this->vehicle->id,
            'type' => 'factura',
            'title' => 'Factura',
            'file_path' => $path,
            'file_size' => 9,
            'mime_type' => 'application/pdf',
        ], $overrides));
    };
});

it('guarda el documento web en el disco local y no en el público', function () {
    $file = UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf');

    actingAs($this->user)
        ->post(route('documents.store', $this->vehicle), [
            'type' => 'factura',
            'title' => 'Factura taller',
            'file' => $file,
        ])
        ->assertRedirect(route('documents.vehicle.index', $this->vehicle));

    $document = Document::firstOrFail();

    expect($document->file_path)->toStartWith("documents/{$this->vehicle->id}/");
    Storage::disk('local')->assertExists($document->file_path);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
    Queue::assertPushed(ParseDocumentJob::class);
});

it('permite al dueño ver el fichero del documento', function () {
    $document = ($this->makeDocument)();

    actingAs($this->user)
        ->get(route('documents.file', $document))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('devuelve 404 si el fichero del documento no existe', function () {
    $document = ($this->makeDocument)();
    Storage::disk('local')->delete($document->file_path);

    actingAs($this->user)
        ->get(route('documents.file', $document))
        ->assertNotFound();
});

it('prohíbe a otro usuario ver el fichero del documento', function () {
    $document = ($this->makeDocument)();
    $otherUser = User::factory()->create();

    actingAs($otherUser)
        ->get(route('documents.file', $document))
        ->assertForbidden();
});

it('redirige al login si no hay sesión al pedir el fichero', function () {
    $document = ($this->makeDocument)();

    $this->get(route('documents.file', $document))
        ->assertRedirect(route('login'));
});

it('rechaza ficheros que no sean pdf o imagen', function (string $name, string $mime) {
    $file = UploadedFile::fake()->create($name, 10, $mime);

    actingAs($this->user)
        ->post(route('documents.store', $this->vehicle), [
            'type' => 'otro',
            'file' => $file,
        ])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with([
    'php' => ['shell.php', 'application/x-php'],
    'html' => ['pagina.html', 'text/html'],
]);

it('rechaza ficheros de más de 10 MB', function () {
    $file = UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf');

    actingAs($this->user)
        ->post(route('documents.store', $this->vehicle), [
            'type' => 'otro',
            'file' => $file,
        ])
        ->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
});

it('borra el fichero si falla el guardado en base de datos', function () {
    Document::creating(fn () => throw new RuntimeException('Fallo de base de datos'));

    $file = UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf');

    expect(fn () => app(UploadDocumentAction::class)->execute($this->vehicle, ['type' => 'factura'], $file))
        ->toThrow(RuntimeException::class);

    expect(Document::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('oculta la ruta del fichero al serializar el documento', function () {
    $document = ($this->makeDocument)();

    expect($document->toArray())->not->toHaveKey('file_path');
});

it('F13: el lector de texto de la factura entiende el importe con miles', function () {
    $job = new ParseDocumentJob(($this->makeDocument)());
    $extract = new \ReflectionMethod($job, 'extractAmount');

    expect($extract->invoke($job, 'TOTAL A PAGAR: 1.234,56 €'))->toBe(1234.56)
        ->and($extract->invoke($job, 'Total: 18.450,00 EUR'))->toBe(18450.0)
        ->and($extract->invoke($job, 'Total 234,50 €'))->toBe(234.5)
        ->and($extract->invoke($job, 'Total: 123.45 EUR'))->toBe(123.45)
        ->and($extract->invoke($job, 'Sin importe'))->toBeNull();
});
