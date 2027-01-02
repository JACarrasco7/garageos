<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->travelTo('2026-06-15');
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 150000]);
});

test('si los km superan en más de 50.000 a los actuales pide confirmación y no guarda', function () {
    actingAs($this->user)
        ->post(route('vehicles.km.store', $this->vehicle), ['km' => 1500000, 'recorded_at' => '2026-06-15'])
        ->assertSessionHasErrors(['km' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    expect($this->vehicle->fresh()->current_km)->toBe(150000);
});

test('con confirmar_km guarda los km aunque el salto sea enorme', function () {
    actingAs($this->user)
        ->post(route('vehicles.km.store', $this->vehicle), ['km' => 1500000, 'recorded_at' => '2026-06-15', 'confirmar_km' => true])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(1500000);
});

test('si los km dan más de 300 al día desde la última lectura buena pide confirmación', function () {
    $this->vehicle->kmHistory()->update(['recorded_at' => '2026-06-01']);
    $this->travelTo('2026-06-11');

    actingAs($this->user)
        ->post(route('vehicles.km.store', $this->vehicle), ['km' => 154000, 'recorded_at' => '2026-06-11'])
        ->assertSessionHasErrors(['km' => 'Has puesto 154.000 km y el coche tenía 150.000. ¿Es correcto?']);
});

test('un salto normal se guarda sin preguntar', function () {
    $this->vehicle->kmHistory()->update(['recorded_at' => '2026-06-01']);
    $this->travelTo('2026-06-11');

    actingAs($this->user)
        ->post(route('vehicles.km.store', $this->vehicle), ['km' => 152000, 'recorded_at' => '2026-06-11'])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(152000);
});

test('el primer dato de un coche con 0 km no pregunta', function () {
    $zero = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 0]);

    actingAs($this->user)
        ->post(route('vehicles.km.store', $zero), ['km' => 1500000, 'recorded_at' => '2026-06-15'])
        ->assertSessionHasNoErrors();

    expect($zero->fresh()->current_km)->toBe(1500000);
});

test('una lectura menor que otra de la misma fecha pide confirmación y se puede guardar', function () {
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 260000]);

    actingAs($this->user)
        ->post(route('vehicles.km.store', $vehicle), ['km' => 100, 'recorded_at' => '2026-06-15'])
        ->assertSessionHasErrors(['km' => 'Es menos que los 260.000 km ya apuntados. ¿Guardar de todas formas?']);

    expect($vehicle->kmHistory()->where('km', 100)->exists())->toBeFalse();

    actingAs($this->user)
        ->post(route('vehicles.km.store', $vehicle), ['km' => 100, 'recorded_at' => '2026-06-15', 'confirmar_km' => true])
        ->assertSessionHasNoErrors();

    expect($vehicle->kmHistory()->where('km', 100)->exists())->toBeTrue()
        ->and($vehicle->fresh()->current_km)->toBe(260000);
});

test('una fecha antigua con menos km que las posteriores no pide confirmación', function () {
    actingAs($this->user)
        ->post(route('vehicles.km.store', $this->vehicle), ['km' => 80000, 'recorded_at' => '2026-01-01'])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->kmHistory()->where('km', 80000)->exists())->toBeTrue();
});

test('pide confirmación en trabajos, varios trabajos, gastos, ITV y averías', function () {
    actingAs($this->user)
        ->post(route('maintenance.store', $this->vehicle), [
            'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-06-15', 'km_at_service' => 1500000,
        ])
        ->assertSessionHasErrors(['km_at_service' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    actingAs($this->user)
        ->post(route('maintenance.bulk.store', $this->vehicle), ['entries' => [[
            'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-06-15', 'km_at_service' => 1500000, 'cost' => '',
        ]]])
        ->assertSessionHasErrors(['entries.0.km_at_service' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    actingAs($this->user)
        ->post(route('expenses.store', $this->vehicle), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-06-15', 'km' => 1500000,
        ])
        ->assertSessionHasErrors(['km' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    actingAs($this->user)
        ->post(route('itv.store', $this->vehicle), [
            'service_date' => '2026-06-15', 'km' => 1500000, 'station' => 'ITV Norte', 'result' => 'favorable',
        ])
        ->assertSessionHasErrors(['km' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    actingAs($this->user)
        ->post(route('issues.store', $this->vehicle), [
            'title' => 'Ruido', 'description' => '', 'reported_date' => '2026-06-15', 'km' => 1500000,
        ])
        ->assertSessionHasErrors(['km' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    expect($this->vehicle->maintenanceEntries()->count())->toBe(0)
        ->and($this->vehicle->expenses()->count())->toBe(0)
        ->and($this->vehicle->issues()->count())->toBe(0);
});

test('con confirmar_km en gastos guarda el gasto', function () {
    actingAs($this->user)
        ->post(route('expenses.store', $this->vehicle), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-06-15', 'km' => 1500000, 'confirmar_km' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->expenses()->count())->toBe(1);
});

test('el invitado también recibe la confirmación en km, trabajos y averías', function () {
    $guest = User::factory()->create();

    VehicleMember::create([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => $guest->id,
        'invited_by' => $this->user->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDays(VehicleMember::DAYS_VALID),
        'accepted_at' => now(),
        'can_view_history' => true,
        'can_view_issues' => true,
        'can_view_alerts' => true,
        'can_view_km' => true,
        'can_add_maintenance' => true,
        'can_update_km' => true,
        'can_add_issues' => true,
    ]);

    actingAs($guest)
        ->post(route('shared.vehicles.km.store', $this->vehicle), ['km' => 1500000, 'recorded_at' => '2026-06-15'])
        ->assertSessionHasErrors(['km' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    actingAs($guest)
        ->post(route('shared.vehicles.maintenance.store', $this->vehicle), [
            'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-06-15', 'km_at_service' => 1500000,
        ])
        ->assertSessionHasErrors(['km_at_service' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    actingAs($guest)
        ->post(route('shared.vehicles.issues.store', $this->vehicle), [
            'title' => 'Ruido', 'description' => '', 'reported_date' => '2026-06-15', 'km' => 1500000,
        ])
        ->assertSessionHasErrors(['km' => 'Has puesto 1.500.000 km y el coche tenía 150.000. ¿Es correcto?']);

    actingAs($guest)
        ->post(route('shared.vehicles.km.store', $this->vehicle), [
            'km' => 1500000, 'recorded_at' => '2026-06-15', 'confirmar_km' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(1500000);
});

test('con confirmar_km en trabajos guarda el trabajo', function () {
    actingAs($this->user)
        ->post(route('maintenance.store', $this->vehicle), [
            'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-06-15', 'km_at_service' => 1500000, 'confirmar_km' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->maintenanceEntries()->count())->toBe(1);
});

test('con confirmar_km en la ITV guarda la inspección', function () {
    actingAs($this->user)
        ->post(route('itv.store', $this->vehicle), [
            'service_date' => '2026-06-15', 'km' => 1500000, 'station' => 'ITV Norte', 'result' => 'favorable', 'confirmar_km' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->maintenanceEntries()->where('type', 'itv')->count())->toBe(1);
});
