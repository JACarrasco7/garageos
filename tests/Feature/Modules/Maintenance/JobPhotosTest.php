<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\PhotoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

/** Un JPEG de 40×20 con la marca «gira 90°» y la palabra GPS dentro de sus metadatos. */
function fotoDeMovil(): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'foto');
    imagejpeg(imagecreatetruecolor(40, 20), $path);
    $tiff = 'MM'.pack('nN', 42, 8).pack('n', 1).pack('nnNnn', 0x0112, 3, 1, 6, 0).pack('N', 0).'GPS-CASA';
    $segment = "Exif\0\0".$tiff;
    $jpeg = file_get_contents($path);
    file_put_contents($path, substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($segment) + 2).$segment.substr($jpeg, 2));

    return new UploadedFile($path, 'movil.jpg', 'image/jpeg', test: true);
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'share_history' => true,
        'current_km' => 50000,
    ]);
    $this->data = ['type' => 'frenos', 'title' => 'Discos', 'km_at_service' => 60000, 'service_date' => '2026-01-10'];
    actingAs($this->user);
});

test('las fotos se guardan derechas y sin la ubicación', function () {
    $path = PhotoStore::store(fotoDeMovil(), 'x', 'local');
    $saved = Storage::disk('local')->get($path);

    expect(array_slice(getimagesizefromstring($saved), 0, 2))->toBe([20, 40])
        ->and($saved)->not->toContain('GPS-CASA');
});

test('un trabajo lleva fotos, se ven en el enlace y se borran con él', function () {
    $this->post(route('maintenance.store', $this->vehicle), [
        ...$this->data, 'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ])->assertSessionHasNoErrors();

    $entry = $this->vehicle->maintenanceEntries()->sole();
    [$first, $second] = $entry->photos;
    Storage::disk('local')->assertExists($first->file_path);

    $this->put(route('maintenance.update', $entry), [...$this->data, 'remove_photos' => [$first->id]])->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($first->file_path);

    $this->get(route('maintenance.photo', $second))->assertOk();
    $this->get(route('maintenance.vehicle.index', $this->vehicle))->assertOk();
    $public = route('public.vehicles.job-photo', [$this->vehicle->qr_token, $second->id]);
    $this->get($public)->assertOk();
    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))->assertInertia(fn ($page) => $page->where('entries.0.photos.0', $public));

    $this->vehicle->update(['share_history' => false]);
    $this->get($public)->assertNotFound();

    actingAs(User::factory()->create())->get(route('maintenance.photo', $second))->assertForbidden();

    actingAs($this->user)->delete(route('maintenance.destroy', $entry));
    Storage::disk('local')->assertMissing($second->file_path);
    expect(MaintenancePhoto::count())->toBe(0);
});

test('no caben más de seis fotos por trabajo', function () {
    $photos = fn (int $count) => array_map(fn ($n) => UploadedFile::fake()->image("{$n}.jpg", 10, 10), range(1, $count));

    $this->post(route('maintenance.store', $this->vehicle), [...$this->data, 'photos' => $photos(4)]);
    $entry = $this->vehicle->maintenanceEntries()->sole();

    $this->put(route('maintenance.update', $entry), [...$this->data, 'photos' => $photos(3)])->assertSessionHasErrors('photos');
    expect($entry->photos()->count())->toBe(4);
});

test('la foto de una factura también pierde la ubicación y un PDF se guarda tal cual', function () {
    $this->post(route('maintenance.store', $this->vehicle), [...$this->data, 'invoice' => fotoDeMovil()])->assertSessionHasNoErrors();
    $this->post(route('documents.store', $this->vehicle), [
        'type' => 'otro', 'file' => UploadedFile::fake()->createWithContent('papel.pdf', "%PDF-1.4\ncontenido"),
    ])->assertSessionHasNoErrors();

    [$photo, $pdf] = $this->vehicle->documents()->oldest('id')->get();
    expect(Storage::disk('local')->get($photo->file_path))->not->toContain('GPS-CASA')
        ->and($photo->mime_type)->toBe('image/jpeg')
        ->and(Storage::disk('local')->get($pdf->file_path))->toContain('contenido');
});
