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

    foreach (['dashboard', 'mobile.dashboard'] as $name) {
        $this->get(route($name))->assertOk()->assertInertia(fn ($page) => $page
            ->where('firstSteps', null)->has('due', 1)->where('vehicles.0.km_stale', false));
    }

    travel(50)->days();
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('vehicles.0.km_stale', true));
});
