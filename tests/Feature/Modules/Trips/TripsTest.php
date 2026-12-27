<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->guest = User::factory()->create();
    $this->route = ['title' => 'Vuelta a la sierra', 'region' => 'Aracena', 'points' => [[37.89, -6.56], [37.87, -6.66], [37.96, -6.75]]];
    $this->meetup = [
        'title' => 'Desayuno y ruta', 'description' => 'Salida a las 9.', 'place' => 'Plaza Alta', 'city' => 'Aracena',
        'starts_at' => now()->addWeek()->format('Y-m-d H:i'), 'max_attendees' => 2,
    ];
});

test('se dibuja una ruta y se calcula su distancia', function () {
    actingAs($this->owner)->post(route('trips.routes.store'), $this->route)->assertSessionHasNoErrors();
    $route = TripRoute::sole();

    expect($route->distance_km)->toBeGreaterThan(20.0)->toBeLessThan(23.0);
    $this->get(route('trips.routes.show', $route))->assertInertia(fn ($page) => $page->has('trip.points', 3)->where('trip.mine', true));

    actingAs($this->guest)->put(route('trips.routes.update', $route), $this->route)->assertForbidden();
    $this->delete(route('trips.routes.destroy', $route))->assertForbidden();
});

test('una ruta necesita al menos dos puntos válidos', function (array $points) {
    actingAs($this->owner)->post(route('trips.routes.store'), [...$this->route, 'points' => $points])->assertSessionHasErrors();

    expect(TripRoute::count())->toBe(0);
})->with([[[[37.89, -6.56]]], [[[137.89, -6.56], [37.87, -6.66]]], [[['x', 'y'], [37.87, -6.66]]]]);

test('se apuntan hasta llenar, y cancelar avisa a los apuntados', function () {
    actingAs($this->owner)->post(route('trips.meetups.store'), $this->meetup)->assertSessionHasNoErrors();
    $meetup = Meetup::sole();

    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('success');
    actingAs(User::factory()->create())->post(route('trips.meetups.attend', $meetup))->assertSessionHas('error');
    expect($meetup->attendees()->count())->toBe(2);

    $this->post(route('trips.meetups.cancel', $meetup))->assertForbidden();
    actingAs($this->owner)->post(route('trips.meetups.cancel', $meetup));

    expect(Notification::where('type', 'quedada')->pluck('user_id')->all())->toBe([$this->guest->id]);
    actingAs($this->guest)->get(route('trips.meetups.index'))->assertInertia(fn ($page) => $page->has('meetups', 0));
});

test('no se organiza en el pasado y las quedadas piden sesión', function () {
    actingAs($this->owner)
        ->post(route('trips.meetups.store'), [...$this->meetup, 'starts_at' => now()->subDay()->format('Y-m-d H:i')])
        ->assertSessionHasErrors(['starts_at' => 'La fecha tiene que ser futura.']);

    auth()->logout();
    $this->get(route('trips.meetups.index'))->assertRedirect(route('login'));
    $this->get(route('community.index'))->assertOk()->assertInertia(fn ($page) => $page->component('Community/Index'));
});

test('una ruta se guarda, se recomienda una vez y se puede ver sin cuenta', function () {
    $trip = TripRoute::create([...$this->route, 'user_id' => $this->owner->id]);

    actingAs($this->guest);
    $this->post(route('trips.routes.mark', $trip), ['kind' => 'saved']);
    $this->post(route('trips.routes.mark', $trip), ['kind' => 'recommended']);
    $this->get(route('trips.routes.show', $trip))->assertInertia(fn ($page) => $page
        ->where('trip.saved', true)->where('trip.recommended', true)->where('trip.recommendations', 1));
    $this->get(route('trips.routes.index', ['saved' => 1]))->assertInertia(fn ($page) => $page->has('routes', 1));

    $this->post(route('trips.routes.mark', $trip), ['kind' => 'recommended']);
    expect($trip->recommendations()->count())->toBe(0);

    actingAs($this->owner)->post(route('trips.routes.mark', $trip), ['kind' => 'recommended'])->assertForbidden();
    $this->get(route('trips.routes.index', ['saved' => 1]))->assertInertia(fn ($page) => $page->has('routes', 0));

    auth()->logout();
    $this->get(route('trips.routes.show', $trip))->assertOk()->assertInertia(fn ($page) => $page->where('trip.author', null));
    $this->post(route('trips.routes.mark', $trip), ['kind' => 'saved'])->assertRedirect(route('login'));
});

test('solo se comparte una ruta que no está oculta', function () {
    $trip = TripRoute::create([...$this->route, 'user_id' => $this->owner->id]);

    $this->get(route('trips.routes.show', $trip))->assertInertia(fn ($page) => $page
        ->where('trip.shareable', true)
        ->where('trip.title', 'Vuelta a la sierra'));

    $trip->forceFill(['hidden_at' => now()])->save();
    $this->get(route('trips.routes.show', $trip))->assertNotFound();

    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($moderator)->get(route('trips.routes.show', $trip))->assertInertia(fn ($page) => $page
        ->where('trip.shareable', false));
});
