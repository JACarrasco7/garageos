<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmTimeline;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->travelTo('2026-06-15');
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 100000]);

    $this->service = fn (string $date, int $km) => $this->vehicle->maintenanceEntries()->create([
        'type' => 'filtros', 'title' => 'Filtros', 'service_date' => $date, 'km_at_service' => $km,
    ]);
});

test('la lectura del alta se atribuye a quien tiene la sesión y nunca al dueño por defecto', function () {
    expect($this->vehicle->kmHistory()->sole()->created_by)->toBeNull();

    $other = User::factory()->create();
    actingAs($other);
    $this->vehicle->update(['current_km' => 105000]);

    expect($this->vehicle->kmHistory()->where('km', 105000)->sole()->created_by)->toBe($other->id);

    actingAs($this->user);
    $newVehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 20000]);

    expect($newVehicle->kmHistory()->sole()->created_by)->toBe($this->user->id);
});

test('el alta deja la primera lectura y guardar otra actualiza el coche', function () {
    expect($this->vehicle->kmHistory()->sole()->km)->toBe(100000);

    $this->travelTo('2026-08-01');

    actingAs($this->user)
        ->post(route('vehicles.km.store', $this->vehicle), ['km' => 102000, 'recorded_at' => '2026-08-01'])
        ->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(102000)
        ->and($this->vehicle->kmHistory()->count())->toBe(2);
});

test('no deja guardar una lectura que no cuadra con las demás', function (int $km, string $date, string $message) {
    ($this->service)('2025-06-15', 80000);

    actingAs($this->user)
        ->post(route('vehicles.km.store', $this->vehicle), ['km' => $km, 'recorded_at' => $date])
        ->assertSessionHasErrors(['km' => $message]);
})->with([
    'baja' => [70000, '2026-01-01', 'Antes de esa fecha ya tenía 80.000 km.'],
    'sube de más' => [120000, '2026-01-01', 'Después de esa fecha tenía 100.000 km.'],
]);

test('un solo dato mal escrito no estropea a los demás', function () {
    ($this->service)('2024-06-15', 60000);
    ($this->service)('2025-01-15', 700000);
    ($this->service)('2025-06-15', 80000);

    $timeline = KmTimeline::for($this->vehicle);

    expect($timeline->isConsistent())->toBeFalse()
        ->and($timeline->readings->where('consistent', false)->pluck('km')->all())->toBe([700000])
        ->and($timeline->perYear())->toBe(20000);
});

test('al borrar la última lectura el coche vuelve a la anterior', function () {
    $this->travelTo('2026-08-01');
    $this->vehicle->update(['current_km' => 900000]);
    $reading = $this->vehicle->kmHistory()->where('km', 900000)->sole();

    actingAs(User::factory()->create())->delete(route('vehicles.km.destroy', $reading))->assertForbidden();
    actingAs($this->user)->delete(route('vehicles.km.destroy', $reading))->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(100000);
});

test('nadie apunta kilómetros en un coche ajeno', function () {
    actingAs(User::factory()->create())
        ->post(route('vehicles.km.store', $this->vehicle), ['km' => 102000, 'recorded_at' => '2026-06-15'])
        ->assertForbidden();
});
