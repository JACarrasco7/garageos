<?php

use App\Models\IdempotencyRecord;
use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Support\PersonalDataMap;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['plate' => '1234BBB']);
});

test('todo modelo o tabla con user_id está tratado en el mapa de datos personales', function () {
    $unhandled = [];

    foreach (Schema::getTables() as $table) {
        $name = $table['name'];

        $columns = collect(Schema::getColumns($name))->pluck('name');

        if ($columns->contains('user_id') && ! array_key_exists($name, PersonalDataMap::TREATED)) {
            $unhandled[] = $name;
        }
    }

    expect($unhandled)->toBe([]);
});

test('la exportación incluye fotos públicas y privadas del coche y la foto de una avería', function () {
    Storage::disk('public')->put('vehicles/1/photos/publica.jpg', 'publica');
    Storage::disk('local')->put('vehicles/1/photos/privada.jpg', 'privada');
    Storage::disk('local')->put('issues/1/ruido.jpg', 'averia');

    VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'lateral',
        'file_path' => 'vehicles/1/photos/publica.jpg',
    ]);
    VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'averia',
        'file_path' => 'vehicles/1/photos/privada.jpg',
    ]);
    VehicleIssue::create([
        'vehicle_id' => $this->vehicle->id,
        'title' => 'Ruido al frenar',
        'reported_date' => '2026-01-01',
        'km' => 1000,
        'photo_path' => 'issues/1/ruido.jpg',
    ]);

    actingAs($this->user)->get(route('data-export.export'))->assertOk();

    $filename = "user-data-{$this->user->id}-".now()->format('Y-m-d').'.zip';
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path("exports/{$filename}"));

    $names = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[] = $zip->getNameIndex($i);
    }

    expect(implode("\n", $names))
        ->toContain('fotos-de-coches/')
        ->toContain('averias/')
        ->toContain('fotos-de-coches.csv')
        ->toContain('averias.csv');

    $zip->close();
});

test('borrar la cuenta elimina la foto privada y su miniatura del disco privado', function () {
    Storage::disk('local')->put('vehicles/1/photos/privada.jpg', 'privada');
    Storage::disk('local')->put('vehicles/1/photos/privada-thumb.jpg', 'thumb');

    $photo = VehiclePhoto::factory()->create([
        'vehicle_id' => $this->vehicle->id,
        'category' => 'averia',
        'file_path' => 'vehicles/1/photos/privada.jpg',
    ]);

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(VehiclePhoto::find($photo->id))->toBeNull();
    Storage::disk('local')->assertMissing(['vehicles/1/photos/privada.jpg', 'vehicles/1/photos/privada-thumb.jpg']);
});

test('borrar la cuenta elimina los registros de envíos repetidos', function () {
    actingAs($this->user)->post(route('expenses.store', $this->vehicle), [
        'category' => 'combustible',
        'amount' => 60,
        'spent_at' => now()->toDateString(),
        '_idempotency_key' => 'gasto-borrado',
    ])->assertRedirect();

    expect(IdempotencyRecord::where('user_id', $this->user->id)->exists())->toBeTrue();

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(IdempotencyRecord::where('user_id', $this->user->id)->exists())->toBeFalse();
});
