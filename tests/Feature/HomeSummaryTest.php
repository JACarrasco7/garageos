<?php

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travel;

test('el inicio guía al usuario nuevo y deja de hacerlo cuando ha dado todos los pasos', function () {
    $user = User::factory()->create();
    actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('firstSteps.done.vehicle', false)->has('vehicles', 0));

    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create(['current_km' => 90000, 'is_active' => true, 'share_history' => true]);
    $vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite', 'service_date' => today(), 'km_at_service' => 90000]);
    AlertRule::updateOrCreate(['vehicle_id' => $vehicle->id, 'type' => 'itv'], ['trigger_date' => today()->addDays(10)]);

    $this->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page
        ->where('firstSteps', null)->has('due', 1)->where('vehicles.0.km_stale', false));

    travel(50)->days();
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('vehicles.0.km_stale', true));
});

test('un gasto reciente con km mantiene al día los kilómetros del inicio y uno sin km no cuenta', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create(['current_km' => 90000, 'is_active' => true]);
    $vehicle->kmHistory()->delete();
    $vehicle->kmHistory()->create(['km' => 80000, 'recorded_at' => now()->subDays(60)]);
    actingAs($user);

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('vehicles.0.km_stale', true));

    $expense = $vehicle->expenses()->create(['category' => 'combustible', 'amount' => 50, 'spent_at' => today(), 'km' => 90000]);
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('vehicles.0.km_stale', false));

    $expense->update(['km' => null]);
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('vehicles.0.km_stale', true));
});

test('el inicio trae el tramo de aceite de cada coche para dibujar el arco', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create(['current_km' => 120000, 'is_active' => true]);
    actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('vehicles.0.oil', null));

    $vehicle->maintenancePlanItems()->create(['type' => 'aceite', 'interval_km' => 15000, 'interval_months' => 12]);
    $vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite', 'service_date' => today()->subMonths(3), 'km_at_service' => 110000]);

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('vehicles.0.oil.lastKm', 110000)
        ->where('vehicles.0.oil.nextKm', 125000));

    $vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite', 'service_date' => today(), 'km_at_service' => 115000]);

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('vehicles.0.oil.lastKm', 115000)
        ->where('vehicles.0.oil.nextKm', 130000));
});

test('un cambio de aceite sin kilómetros no inventa el arco', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create(['current_km' => 120000, 'is_active' => true]);
    $vehicle->maintenancePlanItems()->create(['type' => 'aceite', 'interval_km' => 15000, 'interval_months' => 12]);
    $vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite', 'service_date' => today(), 'km_at_service' => null]);

    actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('vehicles.0.oil', null));
});
