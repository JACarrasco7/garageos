<?php

use App\Models\User;
use App\Modules\Expenses\Support\ExpenseSummary;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Events\KmUpdated;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmTimeline;
use Illuminate\Support\Facades\Event;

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
        ->and($summary['cost_per_km'])->toBe(0.26)
        ->and($summary['by_category'][0])->toBe(['category' => 'combustible', 'amount' => 170.0]);

    actingAs($this->user)->get(route('expenses.index', $this->vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Expenses/Index')->has('expenses.data', 3));
});

test('un gasto con más km actualiza el coche, queda como lectura y avisa por km', function () {
    Event::fake([KmUpdated::class]);

    actingAs($this->user)
        ->post(route('expenses.store', $this->vehicle), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-06-15', 'km' => 10100,
        ])
        ->assertSessionHasNoErrors();

    $reading = KmTimeline::for($this->vehicle)->readings->firstWhere('source', 'gasto');

    expect($this->vehicle->fresh()->current_km)->toBe(10100)
        ->and($reading['km'])->toBe(10100)
        ->and($reading['date'])->toBe('2026-06-15');

    Event::assertDispatched(KmUpdated::class, fn (KmUpdated $event) => $event->vehicle->is($this->vehicle)
        && $event->oldKm === 10000
        && $event->newKm === 10100);
});

test('al editar los km del gasto el coche recalcula su kilometraje', function () {
    actingAs($this->user)
        ->post(route('expenses.store', $this->vehicle), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-06-15', 'km' => 10100,
        ])->assertSessionHasNoErrors();

    $expense = $this->vehicle->expenses()->sole();
    expect($this->vehicle->fresh()->current_km)->toBe(10100);

    actingAs($this->user)
        ->put(route('expenses.update', $expense), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-06-15', 'km' => 10500,
        ])->assertSessionHasNoErrors();
    expect($this->vehicle->fresh()->current_km)->toBe(10500);

    actingAs($this->user)
        ->put(route('expenses.update', $expense), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-06-15', 'km' => 9000,
        ])->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(10000)
        ->and(KmTimeline::for($this->vehicle)->readings->firstWhere('source', 'gasto')['km'])->toBe(9000);
});

test('al borrar el gasto el coche vuelve a la última lectura que queda', function () {
    actingAs($this->user)
        ->post(route('expenses.store', $this->vehicle), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-06-15', 'km' => 10100,
        ])->assertSessionHasNoErrors();

    $expense = $this->vehicle->expenses()->sole();
    expect($this->vehicle->fresh()->current_km)->toBe(10100);

    actingAs($this->user)->delete(route('expenses.destroy', $expense))->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(10000)
        ->and(KmTimeline::for($this->vehicle)->readings->where('source', 'gasto')->count())->toBe(0);
});

test('un gasto con menos km no baja el kilometraje del coche', function () {
    Event::fake([KmUpdated::class]);

    actingAs($this->user)
        ->post(route('expenses.store', $this->vehicle), [
            'category' => 'lavado', 'amount' => 15, 'spent_at' => '2026-06-15', 'km' => 9500,
        ])->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(10000)
        ->and(KmTimeline::for($this->vehicle)->readings->firstWhere('source', 'gasto')['km'])->toBe(9500);

    Event::assertNotDispatched(KmUpdated::class);
});

test('un gasto con fecha anterior a una lectura mayor no cambia el kilometraje del coche', function () {
    $this->travelTo('2026-08-01');
    $this->vehicle->kmHistory()->create(['km' => 10500, 'recorded_at' => '2026-08-01', 'source' => 'manual']);
    Event::fake([KmUpdated::class]);

    actingAs($this->user)
        ->post(route('expenses.store', $this->vehicle), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-07-15', 'km' => 10200,
        ])->assertSessionHasNoErrors();

    expect($this->vehicle->fresh()->current_km)->toBe(10000);
    Event::assertNotDispatched(KmUpdated::class);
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

test('al pasarse de kilómetros o de litros el aviso concierta en singular', function () {
    actingAs($this->user)
        ->post(route('expenses.store', $this->vehicle), [
            'category' => 'combustible', 'amount' => 60, 'spent_at' => '2026-06-15', 'km' => 10000000, 'litres' => 10000,
        ])
        ->assertSessionHasErrors([
            'km' => 'El kilometraje no puede ser mayor que 9999999.',
            'litres' => 'La cantidad de litros no puede ser mayor que 9999.',
        ]);
});
