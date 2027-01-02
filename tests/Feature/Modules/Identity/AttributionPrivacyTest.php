<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
});

test('la copia de datos dice quién apuntó cada cosa', function () {
    $owner = User::factory()->create();
    $guest = User::factory()->create(['name' => 'Ana García López']);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create();

    $vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-06-01', 'km_at_service' => 1000, 'created_by' => $guest->id,
    ]);
    $vehicle->kmHistory()->create([
        'km' => 1000, 'recorded_at' => '2026-06-01', 'source' => 'manual', 'created_by' => $guest->id,
    ]);
    $vehicle->issues()->create([
        'title' => 'Ruido', 'reported_date' => '2026-06-01', 'km' => 1000, 'created_by' => $guest->id,
    ]);

    actingAs($owner)->get(route('data-export.export'))->assertOk();

    $filename = "user-data-{$owner->id}-".now()->format('Y-m-d').'.zip';
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path("exports/{$filename}"));

    expect($zip->getFromName('mantenimientos.csv'))->toContain('Apuntado por')->toContain('Ana G.')
        ->and($zip->getFromName('averias.csv'))->toContain('Apuntado por')->toContain('Ana G.')
        ->and($zip->getFromName('kilometraje.csv'))->toContain('Apuntado por')->toContain('Ana G.');

    $zip->close();
});

test('al borrar una cuenta, lo que apuntó en coches de otros se queda sin su nombre', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $guest = User::factory()->create(['name' => 'Ana García López']);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create();

    $entry = $vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-06-01', 'km_at_service' => 1000, 'created_by' => $guest->id,
    ]);
    $km = $vehicle->kmHistory()->create([
        'km' => 1000, 'recorded_at' => '2026-06-01', 'source' => 'manual', 'created_by' => $guest->id,
    ]);
    $issue = $vehicle->issues()->create([
        'title' => 'Ruido', 'reported_date' => '2026-06-01', 'km' => 1000, 'created_by' => $guest->id,
    ]);

    actingAs($guest)->delete(route('account.delete'), ['current_password' => 'password'])->assertRedirect('/');

    expect($entry->fresh()->created_by)->toBeNull()
        ->and($entry->fresh()->title)->toBe('Aceite')
        ->and($km->fresh()->created_by)->toBeNull()
        ->and($issue->fresh()->created_by)->toBeNull()
        ->and($issue->fresh()->title)->toBe('Ruido');
});
