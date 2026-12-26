<?php

use App\Models\User;
use App\Modules\Expenses\Support\ExpenseSummary;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->travelTo('2026-06-15');
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 10000]);
});

test('suma gastos y mantenimientos, y calcula consumo y coste por km', function () {
    foreach ([['2026-01-10', 10000, 40, 60], ['2026-02-10', 10600, 36, 54], ['2026-03-10', 11200, 36, 56]] as [$date, $km, $litres, $amount]) {
        actingAs($this->user)
            ->post(route('expenses.store', $this->vehicle), [
                'category' => 'combustible', 'amount' => $amount, 'spent_at' => $date, 'km' => $km, 'litres' => $litres,
            ])
            ->assertSessionHasNoErrors();
    }

    $this->vehicle->expenses()->create(['category' => 'seguro', 'amount' => 300, 'spent_at' => '2025-12-01']);
    $this->vehicle->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'service_date' => '2026-01-01', 'km_at_service' => 9000, 'cost' => 100,
    ]);

    $summary = ExpenseSummary::for($this->vehicle, 2026);

    expect($summary['year_total'])->toBe(270.0)
        ->and($summary['total'])->toBe(570.0)
        ->and($summary['years'])->toBe([2026, 2025])
        ->and($summary['consumption'])->toBe(6.0)
        ->and($summary['cost_per_km'])->toBe(0.57)
        ->and($summary['by_category'][0])->toBe(['category' => 'combustible', 'amount' => 170.0]);

    actingAs($this->user)->get(route('expenses.index', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Expenses/Index')->has('expenses', 3));
});

test('los gastos son privados: ni otro usuario ni el enlace público los ven', function () {
    $expense = $this->vehicle->expenses()->create(['category' => 'multa', 'amount' => 123.45, 'spent_at' => '2026-05-01']);

    $this->get(route('public.vehicles.show', $this->vehicle->qr_token))->assertOk()->assertDontSee('123.45');

    actingAs(User::factory()->create());
    $this->get(route('expenses.index', $this->vehicle))->assertForbidden();
    $this->post(route('expenses.store', $this->vehicle), ['category' => 'otro', 'amount' => 1, 'spent_at' => '2026-05-01'])->assertForbidden();
    $this->put(route('expenses.update', $expense), ['category' => 'otro', 'amount' => 1, 'spent_at' => '2026-05-01'])->assertForbidden();
    $this->delete(route('expenses.destroy', $expense))->assertForbidden();
});
