<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    travelTo('2026-06-15 10:00');
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'brand' => 'Seat',
        'model' => 'León',
        'fuel_type' => 'gasolina',
        'current_km' => 50000,
        'is_active' => true,
    ]);
    actingAs($this->user);
});

test('proponer valores rellena valores típicos orientativos sin pisar lo que ya hay', function () {
    $existing = $this->vehicle->maintenancePlanItems()->create([
        'type' => 'aceite',
        'interval_km' => 5000,
        'interval_months' => 6,
        'is_suggested' => false,
    ]);

    $this->post(route('maintenance-plan.propose', $this->vehicle))->assertSessionHasNoErrors();

    expect($existing->fresh()->interval_km)->toBe(5000)
        ->and($existing->fresh()->interval_months)->toBe(6)
        ->and($existing->fresh()->is_suggested)->toBeFalse();

    $items = $this->vehicle->maintenancePlanItems()->get();
    expect($items->pluck('type')->all())->toContain('filtros', 'frenos', 'correa', 'neumaticos', 'bateria', 'liquidos')
        ->and($items->firstWhere('type', 'filtros')->is_suggested)->toBeTrue()
        ->and($items->firstWhere('type', 'filtros')->interval_km)->toBeInt();

    $this->post(route('maintenance-plan.propose', $this->vehicle))->assertSessionHasNoErrors();
    expect($this->vehicle->maintenancePlanItems()->count())->toBe($items->count());

    $electric = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'fuel_type' => 'electrico',
        'current_km' => 10000,
    ]);
    $this->post(route('maintenance-plan.propose', $electric))->assertSessionHasNoErrors();

    $types = $electric->maintenancePlanItems()->pluck('type')->all();
    expect($types)->not->toContain('aceite')
        ->not->toContain('correa')
        ->toContain('frenos', 'neumaticos', 'liquidos');
});

test('calcula la próxima vez por km y por fecha desde el último trabajo y no duplica el aviso de aceite', function () {
    $this->vehicle->maintenancePlanItems()->create([
        'type' => 'aceite', 'interval_km' => 10000, 'interval_months' => 12,
    ]);
    $filters = $this->vehicle->maintenancePlanItems()->create([
        'type' => 'filtros', 'interval_km' => 30000, 'interval_months' => 24,
    ]);

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('maintenancePlan.items.0.has_data', false)
        ->where('maintenancePlan.items.0.next_km', null)
        ->where('maintenancePlan.items.0.next_date', null)
        ->where('maintenancePlan.items.1.has_data', false));

    $this->vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 40000, 'service_date' => '2025-01-10']);
    $this->vehicle->maintenanceEntries()->create(['type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 52000, 'service_date' => '2026-02-01']);
    $this->vehicle->maintenanceEntries()->create(['type' => 'filtros', 'title' => 'Filtros', 'km_at_service' => 50000, 'service_date' => '2026-03-01']);

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('maintenancePlan.items.0.has_data', true)
        ->where('maintenancePlan.items.0.last_km', 52000)
        ->where('maintenancePlan.items.0.last_date', '2026-02-01')
        ->where('maintenancePlan.items.0.next_km', 62000)
        ->where('maintenancePlan.items.0.next_date', '2027-02-01')
        ->where('maintenancePlan.items.1.next_km', 80000)
        ->where('maintenancePlan.items.1.next_date', '2028-03-01'));

    $oilRules = $this->vehicle->alertRules()->where('type', 'aceite')->get();
    expect($oilRules)->toHaveCount(1)
        ->and($oilRules->first()->trigger_km)->toBe(62000)
        ->and($oilRules->first()->trigger_date->toDateString())->toBe('2027-02-01');

    $filterRule = $this->vehicle->alertRules()->where('maintenance_interval_id', $filters->id)->sole();
    expect($filterRule->type)->toBe('custom')
        ->and($filterRule->label)->toBe('Filtros')
        ->and($filterRule->trigger_km)->toBe(80000)
        ->and($filterRule->trigger_date->toDateString())->toBe('2028-03-01');

    $this->get(route('alerts.index'))->assertInertia(fn ($page) => $page
        ->has('upcoming', 2)
        ->where('upcoming.0.title', fn (string $title) => str_contains($title, 'aceite'))
        ->where('upcoming.1.title', fn (string $title) => str_contains($title, 'Filtros')));
});

test('al borrar un trabajo se recalcula la próxima vez y sin trabajos queda sin datos', function () {
    $filters = $this->vehicle->maintenancePlanItems()->create([
        'type' => 'filtros', 'interval_km' => 30000, 'interval_months' => 24,
    ]);

    $old = $this->vehicle->maintenanceEntries()->create(['type' => 'filtros', 'title' => 'Filtros', 'km_at_service' => 40000, 'service_date' => '2024-01-10']);
    $new = $this->vehicle->maintenanceEntries()->create(['type' => 'filtros', 'title' => 'Filtros', 'km_at_service' => 60000, 'service_date' => '2026-01-10']);

    expect($this->vehicle->alertRules()->where('maintenance_interval_id', $filters->id)->sole()->trigger_km)->toBe(90000);

    $this->delete(route('maintenance.destroy', $new))->assertSessionHasNoErrors();

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('maintenancePlan.items.0.last_km', 40000)
        ->where('maintenancePlan.items.0.next_km', 70000)
        ->where('maintenancePlan.items.0.next_date', '2026-01-10'));

    $rule = $this->vehicle->alertRules()->where('maintenance_interval_id', $filters->id)->sole();
    expect($rule->trigger_km)->toBe(70000)
        ->and($rule->trigger_date->toDateString())->toBe('2026-01-10');

    $this->delete(route('maintenance.destroy', $old))->assertSessionHasNoErrors();

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('maintenancePlan.items.0.has_data', false)
        ->where('maintenancePlan.items.0.next_km', null));

    expect($this->vehicle->alertRules()->where('maintenance_interval_id', $filters->id)->exists())->toBeFalse();
});

test('estima km al mes y la fecha de llegada solo con dos lecturas separadas 30 días', function () {
    $this->vehicle->maintenancePlanItems()->create(['type' => 'filtros', 'interval_km' => 30000, 'interval_months' => 24]);
    $this->vehicle->maintenanceEntries()->create(['type' => 'filtros', 'title' => 'Filtros', 'km_at_service' => 50000, 'service_date' => '2026-06-01']);

    $this->vehicle->kmHistory()->delete();

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('maintenancePlan.forecast.km_per_month', null)
        ->where('maintenancePlan.items.0.expected_label', null));

    $this->vehicle->kmHistory()->create(['km' => 50100, 'recorded_at' => '2026-06-30', 'source' => 'manual']);
    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('maintenancePlan.forecast.km_per_month', null));

    $this->vehicle->kmHistory()->delete();
    $this->vehicle->kmHistory()->create(['km' => 40000, 'recorded_at' => '2025-06-15', 'source' => 'manual']);
    $this->vehicle->kmHistory()->create(['km' => 50000, 'recorded_at' => '2026-06-15', 'source' => 'manual']);

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('maintenancePlan.forecast.km_per_month', 833)
        ->where('maintenancePlan.items.0.expected_date', '2028-06-01')
        ->where('maintenancePlan.items.0.expected_label', 'junio de 2028'));
});

test('por tarea estima el mes de llegada y usa la fecha que llegue antes', function () {
    $this->vehicle->kmHistory()->delete();
    $this->vehicle->kmHistory()->create(['km' => 40000, 'recorded_at' => '2025-06-15', 'source' => 'manual']);
    $this->vehicle->kmHistory()->create(['km' => 50000, 'recorded_at' => '2026-06-15', 'source' => 'manual']);

    $this->vehicle->maintenancePlanItems()->create(['type' => 'filtros', 'interval_km' => 10000]);
    $this->vehicle->maintenancePlanItems()->create(['type' => 'aceite', 'interval_km' => 5000, 'interval_months' => 120]);
    $this->vehicle->maintenancePlanItems()->create(['type' => 'frenos', 'interval_km' => 5000, 'interval_months' => 4]);

    foreach (['filtros' => 'Filtros', 'aceite' => 'Aceite', 'frenos' => 'Frenos'] as $type => $title) {
        $this->vehicle->maintenanceEntries()->create([
            'type' => $type, 'title' => $title, 'km_at_service' => 50000, 'service_date' => '2026-06-01',
        ]);
    }

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn ($page) => $page
        ->where('maintenancePlan.forecast.km_per_month', 833)
        ->where('maintenancePlan.items.0.expected_label', 'junio de 2027')
        ->where('maintenancePlan.items.1.expected_label', 'diciembre de 2026')
        ->where('maintenancePlan.items.2.expected_date', '2026-10-01')
        ->where('maintenancePlan.items.2.expected_label', 'octubre de 2026'));
});

test('lo que el usuario escribe como próxima vez manda sobre el plan de esa tarea y sin duplicar el aviso', function () {
    $filters = $this->vehicle->maintenancePlanItems()->create([
        'type' => 'filtros', 'interval_km' => 30000, 'interval_months' => 24,
    ]);
    $this->vehicle->maintenancePlanItems()->create([
        'type' => 'aceite', 'interval_km' => 10000, 'interval_months' => 12,
    ]);

    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'filtros', 'title' => 'Filtros', 'km_at_service' => 50000, 'service_date' => '2026-01-10',
        'next_km' => 70000, 'next_date' => '2027-06-01',
    ])->assertSessionHasNoErrors();

    $filterRule = $this->vehicle->alertRules()->where('maintenance_interval_id', $filters->id)->sole();
    expect($filterRule->trigger_km)->toBe(70000)
        ->and($filterRule->trigger_date->toDateString())->toBe('2027-06-01')
        ->and($this->vehicle->alertRules()->where('type', 'custom')->count())->toBe(1);

    // Si solo escribe la fecha, los km siguen saliendo del plan: 50000 + 30000.
    $this->put(route('maintenance.update', $this->vehicle->maintenanceEntries()->sole()), [
        'type' => 'filtros', 'title' => 'Filtros', 'km_at_service' => 50000, 'service_date' => '2026-01-10',
        'next_date' => '2027-09-01',
    ])->assertSessionHasNoErrors();

    $filterRule->refresh();
    expect($filterRule->trigger_km)->toBe(80000)
        ->and($filterRule->trigger_date->toDateString())->toBe('2027-09-01')
        ->and($this->vehicle->alertRules()->where('type', 'custom')->count())->toBe(1);

    // Sin rellenar nada, el aviso sale del plan.
    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 60000, 'service_date' => '2026-02-01',
    ])->assertSessionHasNoErrors();

    $oilRule = $this->vehicle->alertRules()->where('type', 'aceite')->sole();
    expect($oilRule->trigger_km)->toBe(70000)
        ->and($oilRule->trigger_date->toDateString())->toBe('2027-02-01');

    // En el aceite del plan, lo que escribe el usuario manda sin crear otro aviso.
    $this->put(route('maintenance.update', $this->vehicle->maintenanceEntries()->where('type', 'aceite')->sole()), [
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 60000, 'service_date' => '2026-02-01',
        'next_km' => 68000,
    ])->assertSessionHasNoErrors();

    $oilRule->refresh();
    expect($oilRule->trigger_km)->toBe(68000)
        ->and($oilRule->trigger_date->toDateString())->toBe('2027-02-01')
        ->and($this->vehicle->alertRules()->where('type', 'aceite')->count())->toBe(1);
});

test('un trabajo nuevo sin fecha ni km no reactiva un aviso del plan que el usuario apagó', function () {
    $this->vehicle->maintenancePlanItems()->create([
        'type' => 'aceite', 'interval_km' => 10000, 'interval_months' => 12,
    ]);
    $off = $this->vehicle->alertRules()->create([
        'type' => 'aceite', 'trigger_km' => 99999, 'trigger_date' => '2027-03-01', 'is_active' => false,
    ]);

    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 60000, 'service_date' => '2026-02-01',
    ])->assertSessionHasNoErrors();

    // Como en master: el aviso sigue apagado y los valores del plan los pone MaintenancePlanAlertSync.
    $rule = $this->vehicle->alertRules()->where('type', 'aceite')->sole();
    expect($rule->is($off))->toBeTrue()
        ->and($rule->is_active)->toBeFalse()
        ->and($rule->trigger_km)->toBe(70000)
        ->and($rule->trigger_date->toDateString())->toBe('2027-02-01');
});

test('editar solo el título o el coste de un trabajo del plan conserva la fecha puesta a mano', function () {
    $this->vehicle->maintenancePlanItems()->create([
        'type' => 'aceite', 'interval_km' => 10000, 'interval_months' => 12,
    ]);

    $this->post(route('maintenance.store', $this->vehicle), [
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 60000, 'service_date' => '2026-02-01',
        'next_date' => '2027-06-01',
    ])->assertSessionHasNoErrors();

    $entry = $this->vehicle->maintenanceEntries()->sole();

    $this->put(route('maintenance.update', $entry), [
        'type' => 'aceite', 'title' => 'Aceite y filtro', 'km_at_service' => 60000, 'service_date' => '2026-02-01',
    ])->assertSessionHasNoErrors();

    $rule = $this->vehicle->alertRules()->where('type', 'aceite')->sole();
    expect($rule->trigger_date->toDateString())->toBe('2027-06-01');

    $this->put(route('maintenance.update', $entry), [
        'type' => 'aceite', 'title' => 'Aceite y filtro', 'km_at_service' => 60000, 'service_date' => '2026-02-01',
        'cost' => 120,
    ])->assertSessionHasNoErrors();

    expect($rule->fresh()->trigger_date->toDateString())->toBe('2027-06-01');
});

test('solo el dueño ve y edita el plan', function () {
    $item = $this->vehicle->maintenancePlanItems()->create([
        'type' => 'filtros', 'interval_km' => 30000, 'interval_months' => 24,
    ]);

    actingAs(User::factory()->create());

    $this->get(route('vehicles.show', $this->vehicle))->assertForbidden();
    $this->post(route('maintenance-plan.propose', $this->vehicle))->assertForbidden();
    $this->post(route('maintenance-plan.store', $this->vehicle), ['type' => 'frenos', 'interval_km' => 30000])->assertForbidden();
    $this->put(route('maintenance-plan.update', ['vehicle' => $this->vehicle, 'interval' => $item]), ['interval_km' => 40000])->assertForbidden();
    $this->post(route('maintenance-plan.confirm', ['vehicle' => $this->vehicle, 'interval' => $item]))->assertForbidden();
    $this->delete(route('maintenance-plan.destroy', ['vehicle' => $this->vehicle, 'interval' => $item]))->assertForbidden();

    expect($item->fresh()->interval_km)->toBe(30000)
        ->and($this->vehicle->maintenancePlanItems()->count())->toBe(1);
});

test('añade, edita, confirma y quita tareas con su validación y su aviso', function () {
    $this->post(route('maintenance-plan.store', $this->vehicle), ['type' => 'filtros'])
        ->assertSessionHasErrors(['interval_km', 'interval_months']);
    $this->post(route('maintenance-plan.store', $this->vehicle), ['type' => 'otra', 'interval_km' => 100000])
        ->assertSessionHasErrors('name');

    $this->post(route('maintenance-plan.store', $this->vehicle), ['type' => 'filtros', 'interval_km' => 25000])
        ->assertSessionHasNoErrors();
    $item = $this->vehicle->maintenancePlanItems()->where('type', 'filtros')->sole();
    expect($item->interval_km)->toBe(25000)->and($item->is_suggested)->toBeFalse();

    $this->post(route('maintenance-plan.store', $this->vehicle), ['type' => 'filtros', 'interval_km' => 30000])
        ->assertSessionHasErrors('type');

    $this->put(route('maintenance-plan.update', ['vehicle' => $this->vehicle, 'interval' => $item]), ['interval_km' => 40000])
        ->assertSessionHasNoErrors();
    expect($item->fresh()->interval_km)->toBe(40000)->and($item->fresh()->interval_months)->toBeNull();

    $this->vehicle->maintenanceEntries()->create(['type' => 'filtros', 'title' => 'Filtros', 'km_at_service' => 50000, 'service_date' => '2026-06-01']);
    expect($this->vehicle->alertRules()->where('maintenance_interval_id', $item->id)->sole()->trigger_km)->toBe(90000);

    $suggested = $this->vehicle->maintenancePlanItems()->create(['type' => 'bateria', 'interval_months' => 48, 'is_suggested' => true]);
    $this->post(route('maintenance-plan.confirm', ['vehicle' => $this->vehicle, 'interval' => $suggested]))->assertSessionHasNoErrors();
    expect($suggested->fresh()->is_suggested)->toBeFalse();

    $custom = $this->vehicle->maintenancePlanItems()->create([
        'type' => 'otra', 'name' => 'Aire acondicionado', 'interval_months' => 12,
    ]);
    $this->vehicle->maintenanceEntries()->create(['type' => 'otro', 'title' => 'Aire acondicionado', 'km_at_service' => 50000, 'service_date' => '2026-06-01']);
    expect($this->vehicle->alertRules()->where('maintenance_interval_id', $custom->id)->sole()->label)->toBe('Aire acondicionado')
        ->and($this->vehicle->alertRules()->where('maintenance_interval_id', $custom->id)->sole()->trigger_date->toDateString())->toBe('2027-06-01');

    $this->delete(route('maintenance-plan.destroy', ['vehicle' => $this->vehicle, 'interval' => $item]))->assertSessionHasNoErrors();
    expect($this->vehicle->maintenancePlanItems()->whereKey($item->id)->exists())->toBeFalse()
        ->and($this->vehicle->alertRules()->where('maintenance_interval_id', $item->id)->exists())->toBeFalse();
});
