<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->garage = Garage::factory()->create(['user_id' => $this->user->id]);
});

function apuntar(Vehicle $coche, float $coste): void
{
    $coche->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Cambio de aceite', 'km_at_service' => 1000, 'service_date' => '2026-01-10', 'cost' => $coste,
    ]);
}

test('las cifras de mantenimiento suman todos los coches del usuario y ninguno ajeno', function () {
    apuntar(Vehicle::factory()->create(['garage_id' => $this->garage->id, 'current_km' => 600]), 100.50);
    apuntar(Vehicle::factory()->create(['garage_id' => $this->garage->id, 'current_km' => 400]), 99.50);
    apuntar(Vehicle::factory()->create(['current_km' => 10]), 9999);

    actingAs($this->user)->get(route('maintenance.index'))->assertInertia(fn ($page) => $page
        ->where('stats.total_cost', fn ($total) => (float) $total === 200.0)
        ->where('stats.cost_per_km', 0.2)
        ->where('stats.entries_count', 2));
});

test('sin kilómetros no se inventa un coste por km', function () {
    Vehicle::factory()->create(['garage_id' => $this->garage->id, 'current_km' => 0]);

    actingAs($this->user)->get(route('maintenance.index'))->assertInertia(fn ($page) => $page->where('stats.cost_per_km', null));
});
