<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Support\WorkshopPicker;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['current_km' => 50000]);
});

test('el buscador de talleres del formulario exige sesión', function () {
    $this->getJson(route('workshops.search', ['q' => 'huelva']))->assertUnauthorized();
});

test('el buscador devuelve como mucho 20 talleres publicados que coinciden por nombre o ciudad', function () {
    Workshop::factory()->count(25)->create(['name' => 'Taller Huelva', 'city' => 'Huelva', 'is_verified' => true]);
    Workshop::factory()->create(['name' => 'Taller Huelva oculto', 'city' => 'Huelva', 'is_verified' => false]);
    $seville = Workshop::factory()->create(['name' => 'Mecánica del Sur', 'city' => 'Sevilla', 'is_verified' => true]);

    actingAs($this->user);

    $response = $this->getJson(route('workshops.search', ['q' => 'huelva']))
        ->assertOk()
        ->assertJsonCount(WorkshopPicker::LIMIT, 'workshops');

    expect(array_keys($response->json('workshops.0')))->toEqualCanonicalizing(['id', 'name', 'city', 'province'])
        ->and(collect($response->json('workshops'))->pluck('name'))->not->toContain('Taller Huelva oculto');

    $byCity = $this->getJson(route('workshops.search', ['q' => 'SEVILLA']))->assertOk()->json('workshops');
    expect($byCity)->toHaveCount(1)
        ->and($byCity[0]['id'])->toBe($seville->id)
        ->and($byCity[0]['name'])->toBe('Mecánica del Sur');

    $byName = $this->getJson(route('workshops.search', ['q' => 'MECÁNICA']))->assertOk()->json('workshops');
    expect($byName)->toHaveCount(1)
        ->and($byName[0]['id'])->toBe($seville->id);

    $this->getJson(route('workshops.search', ['q' => 'oculto']))
        ->assertOk()
        ->assertJsonCount(0, 'workshops');

    $this->getJson(route('workshops.search'))
        ->assertOk()
        ->assertJsonCount(0, 'workshops');
});

test('el buscador encuentra talleres por provincia aunque no tengan ciudad ni la provincia en el nombre', function () {
    $provinceOnly = Workshop::factory()->create(['name' => 'Talleres del Condado', 'city' => null, 'province' => 'Huelva', 'is_verified' => true]);
    Workshop::factory()->create(['name' => 'Taller sin provincia', 'city' => null, 'province' => null, 'is_verified' => true]);
    Workshop::factory()->create(['name' => 'Talleres Ocultos', 'city' => null, 'province' => 'Huelva', 'is_verified' => false]);
    actingAs($this->user);

    $results = $this->getJson(route('workshops.search', ['q' => 'HUELVA']))->assertOk()->json('workshops');

    expect($results)->toHaveCount(1)
        ->and($results[0]['id'])->toBe($provinceOnly->id)
        ->and($results[0]['city'])->toBeNull()
        ->and($results[0]['province'])->toBe('Huelva');
});

test('el buscador por provincia deja primero las coincidencias de nombre o ciudad y respeta el límite de 20', function () {
    $nameMatch = Workshop::factory()->create(['name' => 'Huelva Motor', 'city' => 'Cádiz', 'province' => 'Cádiz', 'is_verified' => true]);
    $cityMatch = Workshop::factory()->create(['name' => 'Mecánica Sur', 'city' => 'Huelva', 'province' => 'Sevilla', 'is_verified' => true]);
    Workshop::factory()->count(25)->create(['name' => 'Taller de provincia', 'city' => null, 'province' => 'Huelva', 'is_verified' => true]);
    actingAs($this->user);

    $results = $this->getJson(route('workshops.search', ['q' => 'huelva']))->assertOk()->json('workshops');

    expect($results)->toHaveCount(WorkshopPicker::LIMIT)
        ->and(array_slice(array_column($results, 'id'), 0, 2))->toBe([$nameMatch->id, $cityMatch->id])
        ->and(collect($results)->pluck('city')->contains('Huelva'))->toBeTrue();
});

test('el buscador valida el texto', function () {
    actingAs($this->user);

    $this->getJson(route('workshops.search', ['q' => str_repeat('a', 101)]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('q');

    $this->getJson(route('workshops.search', ['q' => ['texto']]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('q');
});

test('el buscador está limitado por minuto', function () {
    actingAs($this->user);

    for ($i = 0; $i < 60; $i++) {
        $this->getJson(route('workshops.search', ['q' => 'huelva']))->assertOk();
    }

    $this->getJson(route('workshops.search', ['q' => 'huelva']))->assertTooManyRequests();
});

test('el formulario de mantenimiento no lleva la lista entera de talleres y al editar enseña el elegido', function () {
    Workshop::factory()->count(30)->create(['is_verified' => true]);
    $chosen = Workshop::factory()->create(['name' => 'Taller Elegido', 'city' => 'Huelva', 'province' => 'Huelva', 'is_verified' => true]);
    actingAs($this->user);

    $this->get(route('maintenance.create', $this->vehicle))
        ->assertInertia(fn ($page) => $page
            ->component('Maintenance/Create')
            ->missing('workshops')
            ->where('workshop', null));

    $entry = MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id, 'workshop_id' => $chosen->id, 'type' => 'aceite',
        'title' => 'Aceite', 'km_at_service' => 50000, 'service_date' => '2026-01-10',
    ]);

    $this->get(route('maintenance.edit', $entry))
        ->assertInertia(fn ($page) => $page
            ->component('Maintenance/Create')
            ->missing('workshops')
            ->where('workshop.id', $chosen->id)
            ->where('workshop.name', 'Taller Elegido')
            ->where('workshop.city', 'Huelva')
            ->where('workshop.province', 'Huelva'));

    $provinceOnly = Workshop::factory()->create(['name' => 'Taller del Condado', 'city' => null, 'province' => 'Huelva', 'is_verified' => true]);
    $provinceEntry = MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id, 'workshop_id' => $provinceOnly->id, 'type' => 'aceite',
        'title' => 'Aceite', 'km_at_service' => 50000, 'service_date' => '2026-01-10',
    ]);

    $this->get(route('maintenance.edit', $provinceEntry))
        ->assertInertia(fn ($page) => $page
            ->component('Maintenance/Create')
            ->where('workshop.id', $provinceOnly->id)
            ->where('workshop.city', null)
            ->where('workshop.province', 'Huelva'));

    $plain = MaintenanceEntry::create([
        'vehicle_id' => $this->vehicle->id, 'workshop_id' => null, 'type' => 'itv',
        'title' => 'ITV', 'km_at_service' => 50000, 'service_date' => '2026-01-11',
    ]);

    $this->get(route('maintenance.edit', $plain))
        ->assertInertia(fn ($page) => $page->where('workshop', null));
});

test('el taller del mantenimiento sigue siendo opcional y solo admite publicados', function () {
    $verified = Workshop::factory()->create(['is_verified' => true]);
    $hidden = Workshop::factory()->create(['is_verified' => false]);
    actingAs($this->user);

    $data = ['type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => 51000, 'service_date' => '2026-01-10'];

    $this->post(route('maintenance.store', $this->vehicle), $data)->assertSessionHasNoErrors();
    $this->post(route('maintenance.store', $this->vehicle), [...$data, 'workshop_id' => $hidden->id])->assertSessionHasErrors('workshop_id');
    $this->post(route('maintenance.store', $this->vehicle), [...$data, 'workshop_id' => $verified->id])->assertSessionHasNoErrors();

    expect(MaintenanceEntry::where('workshop_id', $verified->id)->count())->toBe(1);
});

test('el buscador de talleres del formulario busca sin tildes ni mayúsculas y escapa comodines', function () {
    $workshop = Workshop::factory()->create([
        'name' => 'Mecánica del Sur', 'city' => 'Alcalá de Guadaíra', 'province' => 'Sevilla', 'is_verified' => true,
    ]);
    Workshop::factory()->create(['name' => 'Taller 100%', 'is_verified' => true]);
    Workshop::factory()->create(['name' => 'Taller 100 grados', 'is_verified' => true]);
    actingAs($this->user);

    foreach (['mecanica', 'MECÁNICA', 'alcala', 'sevilla'] as $term) {
        $results = $this->getJson(route('workshops.search', ['q' => $term]))->assertOk()->json('workshops');
        expect($results)->toHaveCount(1)->and($results[0]['id'])->toBe($workshop->id);
    }

    $escaped = $this->getJson(route('workshops.search', ['q' => '100%']))->assertOk()->json('workshops');
    expect($escaped)->toHaveCount(1)->and($escaped[0]['name'])->toBe('Taller 100%');
});
