<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->user->id])->id, 'current_km' => 100000,
    ]);
    $this->rows = [
        ['type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2025-03-01', 'km_at_service' => 90000, 'cost' => 95],
        ['type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2023-03-01', 'km_at_service' => 70000, 'cost' => ''],
        ['type' => 'modificacion', 'title' => 'Muelles', 'service_date' => '2024-01-01', 'km_at_service' => 80000, 'cost' => null],
    ];
});

test('se pasan varios trabajos de una vez, en cualquier orden', function () {
    actingAs($this->user)->post(route('maintenance.bulk.store', $this->vehicle), ['entries' => $this->rows])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('maintenance.vehicle.index', $this->vehicle));

    expect($this->vehicle->maintenanceEntries()->count())->toBe(3)
        ->and($this->vehicle->fresh()->current_km)->toBe(100000)
        ->and($this->vehicle->alertRules()->where('type', 'aceite')->sole()->trigger_km)->toBe(100000);
});

test('si una fila está mal no se guarda ninguna y se sabe cuál es', function () {
    $this->rows[1]['km_at_service'] = '';

    actingAs($this->user)->post(route('maintenance.bulk.store', $this->vehicle), ['entries' => $this->rows])
        ->assertSessionHasErrors(['entries.1.km_at_service' => 'Faltan los km.']);

    expect($this->vehicle->maintenanceEntries()->count())->toBe(0);
});

test('no se pueden pasar trabajos al coche de otro', function () {
    actingAs(User::factory()->create())->get(route('maintenance.bulk', $this->vehicle))->assertForbidden();
    $this->post(route('maintenance.bulk.store', $this->vehicle), ['entries' => $this->rows])->assertForbidden();
});
