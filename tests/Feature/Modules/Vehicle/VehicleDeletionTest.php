<?php

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Models\VehiclePhoto;
use App\Modules\Vehicle\Models\VehicleShareLink;
use App\Modules\Vehicle\Models\VehicleTransfer;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'plate' => '1234-ABC', 'brand' => 'Seat', 'model' => 'León', 'is_active' => true,
    ]);
    $this->vehicle->kmHistory()->delete();
});

function llenarCoche(Vehicle $vehicle, User $owner): void
{
    Storage::disk('local')->put('vehicles/1/privada.jpg', 'privada');
    Storage::disk('local')->put('vehicles/1/privada-thumb.jpg', 'thumb');
    Storage::disk('local')->put('vehicles/1/publica.jpg', 'publica');
    Storage::disk('public')->put('vehicles/1/publica.jpg', 'publica');
    Storage::disk('public')->put('vehicles/1/publica-thumb.jpg', 'thumb');
    Storage::disk('local')->put('documents/itv.pdf', 'pdf');
    Storage::disk('local')->put('maintenance/aceite.jpg', 'foto');
    Storage::disk('local')->put('issues/ruido.jpg', 'foto');

    VehiclePhoto::factory()->create(['vehicle_id' => $vehicle->id, 'category' => 'averia', 'file_path' => 'vehicles/1/privada.jpg']);
    VehiclePhoto::factory()->create(['vehicle_id' => $vehicle->id, 'category' => 'lateral', 'file_path' => 'vehicles/1/publica.jpg']);
    Document::create([
        'vehicle_id' => $vehicle->id, 'type' => 'itv', 'title' => 'ITV', 'file_path' => 'documents/itv.pdf',
    ]);
    $entry = MaintenanceEntry::create([
        'vehicle_id' => $vehicle->id, 'type' => 'aceite', 'title' => 'Aceite',
        'km_at_service' => 50000, 'service_date' => '2026-01-01',
    ]);
    MaintenancePhoto::create(['maintenance_entry_id' => $entry->id, 'file_path' => 'maintenance/aceite.jpg']);
    VehicleIssue::create([
        'vehicle_id' => $vehicle->id, 'title' => 'Ruido', 'reported_date' => '2026-01-01',
        'km' => 50000, 'photo_path' => 'issues/ruido.jpg',
    ]);
    $vehicle->expenses()->create(['category' => 'multa', 'amount' => 100, 'spent_at' => '2026-01-01']);
    AlertRule::create(['vehicle_id' => $vehicle->id, 'type' => 'itv', 'trigger_date' => '2027-01-01']);
    $vehicle->kmHistory()->create(['km' => 50000, 'recorded_at' => '2026-01-01']);
    VehicleMember::create([
        'vehicle_id' => $vehicle->id, 'invited_by' => $owner->id, 'token' => 'member-token',
        'expires_at' => now()->addWeek(),
    ]);
    VehicleShareLink::create(['vehicle_id' => $vehicle->id, 'name' => 'Comprador', 'token' => 'share-token']);
    VehicleTransfer::create([
        'vehicle_id' => $vehicle->id, 'from_user_id' => $owner->id, 'token' => 'transfer-token',
        'include_invoices' => false, 'expires_at' => now()->addWeek(),
    ]);
    Notification::create([
        'user_id' => $owner->id, 'vehicle_id' => $vehicle->id, 'type' => 'itv',
        'title' => 'ITV', 'body' => 'Vence pronto', 'channel' => 'in_app',
    ]);
}

test('borrar un coche exige escribir su matrícula o su nombre', function () {
    llenarCoche($this->vehicle, $this->user);

    actingAs($this->user)->delete(route('vehicles.destroy', $this->vehicle), [])->assertSessionHasErrors('confirmation');
    actingAs($this->user)->delete(route('vehicles.destroy', $this->vehicle), ['confirmation' => 'otro coche'])
        ->assertSessionHasErrors('confirmation');

    expect(Vehicle::find($this->vehicle->id))->not->toBeNull();
    Storage::disk('local')->assertExists('documents/itv.pdf');
});

test('borrar un coche elimina sus datos relacionados y sus ficheros privados y públicos', function () {
    llenarCoche($this->vehicle, $this->user);

    actingAs($this->user)
        ->delete(route('vehicles.destroy', $this->vehicle), ['confirmation' => '1234abc'])
        ->assertRedirect(route('vehicles.index'))
        ->assertSessionHasNoErrors();

    expect(Vehicle::find($this->vehicle->id))->toBeNull()
        ->and(VehiclePhoto::where('vehicle_id', $this->vehicle->id)->count())->toBe(0)
        ->and(Document::where('vehicle_id', $this->vehicle->id)->count())->toBe(0)
        ->and(MaintenanceEntry::where('vehicle_id', $this->vehicle->id)->count())->toBe(0)
        ->and(MaintenancePhoto::count())->toBe(0)
        ->and(VehicleIssue::where('vehicle_id', $this->vehicle->id)->count())->toBe(0)
        ->and(AlertRule::where('vehicle_id', $this->vehicle->id)->count())->toBe(0)
        ->and(Notification::where('vehicle_id', $this->vehicle->id)->count())->toBe(0)
        ->and(VehicleMember::where('vehicle_id', $this->vehicle->id)->count())->toBe(0)
        ->and(VehicleShareLink::where('vehicle_id', $this->vehicle->id)->count())->toBe(0)
        ->and(VehicleTransfer::where('vehicle_id', $this->vehicle->id)->count())->toBe(0);

    Storage::disk('local')->assertMissing([
        'vehicles/1/privada.jpg', 'vehicles/1/privada-thumb.jpg', 'documents/itv.pdf',
        'maintenance/aceite.jpg', 'issues/ruido.jpg',
    ]);
    Storage::disk('public')->assertMissing(['vehicles/1/publica.jpg', 'vehicles/1/publica-thumb.jpg']);
});

test('borrar un coche también vale escribiendo su nombre sin distinguir mayúsculas', function () {
    actingAs($this->user)
        ->delete(route('vehicles.destroy', $this->vehicle), ['confirmation' => '  seat león '])
        ->assertRedirect(route('vehicles.index'))
        ->assertSessionHasNoErrors();

    expect(Vehicle::find($this->vehicle->id))->toBeNull();
});

test('otro usuario no puede borrar ni desactivar el coche', function () {
    llenarCoche($this->vehicle, $this->user);
    $intruso = User::factory()->create();

    actingAs($intruso)
        ->delete(route('vehicles.destroy', $this->vehicle), ['confirmation' => '1234ABC'])
        ->assertForbidden();
    actingAs($intruso)->put(route('vehicles.deactivate', $this->vehicle))->assertForbidden();

    expect(Vehicle::find($this->vehicle->id))->not->toBeNull()
        ->and($this->vehicle->fresh()->is_active)->toBeTrue();
    Storage::disk('local')->assertExists('documents/itv.pdf');
});

test('desactivar el coche solo lo oculta sin borrar nada', function () {
    actingAs($this->user)
        ->put(route('vehicles.deactivate', $this->vehicle))
        ->assertRedirect(route('vehicles.index'));

    expect($this->vehicle->fresh()->is_active)->toBeFalse()
        ->and(Vehicle::find($this->vehicle->id))->not->toBeNull();
});
