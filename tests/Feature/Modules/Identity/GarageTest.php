<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->garage = Garage::factory()->for($this->user)->create(['name' => 'Casa']);
});

test('lista, abre, crea y renombra sus garajes', function () {
    Vehicle::factory()->for($this->garage)->create();
    actingAs($this->user);

    $this->get(route('garages.index'))->assertInertia(fn ($page) => $page->component('Garage/Index')->where('garages.0.vehicles_count', 1));
    $this->get(route('garages.show', $this->garage))->assertInertia(fn ($page) => $page->component('Garage/Show')->has('vehicles', 1));
    $this->post(route('garages.store'), ['name' => 'Trabajo'])->assertSessionHasNoErrors();
    $this->put(route('garages.update', $this->garage), ['name' => 'Mi casa']);

    expect($this->user->garages()->pluck('name')->sort()->values()->all())->toBe(['Mi casa', 'Trabajo']);
});

test('solo se borra un garaje vacío', function () {
    $vehicle = Vehicle::factory()->for($this->garage)->create();
    actingAs($this->user);

    $this->delete(route('garages.destroy', $this->garage))->assertSessionHas('error');
    expect($this->garage->fresh())->not->toBeNull();

    $vehicle->delete();
    $this->delete(route('garages.destroy', $this->garage))->assertRedirect(route('garages.index'));
    expect($this->garage->fresh())->toBeNull();
});

test('no se toca el garaje de otro', function () {
    $this->get(route('garages.index'))->assertRedirect(route('login'));

    actingAs(User::factory()->create());
    $this->get(route('garages.show', $this->garage))->assertForbidden();
    $this->put(route('garages.update', $this->garage), ['name' => 'x'])->assertForbidden();
    $this->delete(route('garages.destroy', $this->garage))->assertForbidden();
});

test('los errores salen en español y la ayuda vieja redirige', function () {
    actingAs($this->user)->post(route('garages.store'), [])->assertSessionHasErrors(['name' => 'Falta el nombre.']);

    $this->get('/ayuda/pagos')->assertRedirect('/ayuda');
    $this->get('/privacidad')->assertOk();
});
