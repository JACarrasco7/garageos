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

test('el GPX de una ruta visible se descarga con o sin sesión y nunca si está oculta', function () {
    $trip = TripRoute::create([
        ...$this->route,
        'title' => 'Sierra & río',
        'description' => 'Curvas <buenas>',
        'user_id' => $this->owner->id,
    ]);

    $response = $this->get(route('trips.routes.gpx', $trip))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/gpx+xml; charset=utf-8');
    expect((string) $response->headers->get('Content-Disposition'))
        ->toContain('attachment')
        ->toContain('sierra-rio.gpx');

    $dom = new DOMDocument;
    expect($dom->loadXML($response->getContent()))->toBeTrue();
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('g', 'http://www.topografix.com/GPX/1/1');
    expect($xpath->query('//g:trkpt'))->toHaveCount(3)
        ->and($xpath->evaluate('string(//g:metadata/g:name)'))->toBe('Sierra & río')
        ->and($xpath->evaluate('string(//g:metadata/g:desc)'))->toBe('Curvas <buenas>')
        ->and($xpath->evaluate('string(//g:trkpt[1]/@lat)'))->toBe('37.8900000')
        ->and($xpath->evaluate('string(//g:trkpt[3]/@lon)'))->toBe('-6.7500000');

    actingAs($this->guest);
    $this->get(route('trips.routes.gpx', $trip))->assertOk();

    $trip->forceFill(['hidden_at' => now()])->save();
    $this->get(route('trips.routes.gpx', $trip))->assertNotFound();

    actingAs($this->owner);
    $this->get(route('trips.routes.gpx', $trip))->assertNotFound();

    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($moderator)->get(route('trips.routes.gpx', $trip))->assertNotFound();
});

test('las etiquetas de una ruta son una lista cerrada y se guardan', function () {
    actingAs($this->owner)
        ->post(route('trips.routes.store'), [...$this->route, 'tags' => ['curvas', 'inventada']])
        ->assertSessionHasErrors('tags.1');
    expect(TripRoute::count())->toBe(0);

    actingAs($this->owner)
        ->post(route('trips.routes.store'), [...$this->route, 'tags' => 'curvas'])
        ->assertSessionHasErrors('tags');

    actingAs($this->owner)
        ->post(route('trips.routes.store'), [...$this->route, 'tags' => ['curvas', 'costa']])
        ->assertSessionHasNoErrors();
    $trip = TripRoute::sole();

    expect($trip->tags)->toBe(['curvas', 'costa']);
    $this->get(route('trips.routes.show', $trip))->assertInertia(fn ($page) => $page->where('trip.tags', ['curvas', 'costa']));
    $this->get(route('trips.routes.edit', $trip))->assertInertia(fn ($page) => $page
        ->where('trip.tags', ['curvas', 'costa'])
        ->where('tagOptions', TripRoute::TAGS));

    actingAs($this->owner)
        ->put(route('trips.routes.update', $trip), [...$this->route, 'tags' => ['miradores', 'falsa']])
        ->assertSessionHasErrors('tags.1');
    expect($trip->fresh()->tags)->toBe(['curvas', 'costa']);
});

test('se filtran las rutas por longitud y etiquetas', function () {
    TripRoute::create([
        ...$this->route,
        'title' => 'Corta',
        'points' => [[37.89, -6.56], [37.90, -6.56]],
        'tags' => ['costa'],
        'user_id' => $this->owner->id,
    ]);
    TripRoute::create([
        ...$this->route,
        'title' => 'Media',
        'points' => [[37.0, -6.5], [37.9, -6.5]],
        'tags' => ['curvas', 'miradores'],
        'user_id' => $this->owner->id,
    ]);
    TripRoute::create([
        ...$this->route,
        'title' => 'Larga',
        'points' => [[36.0, -6.5], [38.0, -6.5]],
        'tags' => ['puerto de montaña'],
        'user_id' => $this->owner->id,
    ]);
    $hidden = TripRoute::create([
        ...$this->route,
        'title' => 'Oculta',
        'points' => [[37.89, -6.56], [37.90, -6.56]],
        'tags' => ['costa'],
        'user_id' => $this->owner->id,
    ]);
    $hidden->forceFill(['hidden_at' => now()])->save();

    actingAs($this->guest);

    $this->get(route('trips.routes.index', ['length' => TripRoute::LENGTH_UNDER_50]))
        ->assertInertia(fn ($page) => $page
            ->has('routes', 1)
            ->where('routes.0.title', 'Corta')
            ->where('routes.0.tags', ['costa'])
            ->where('length', TripRoute::LENGTH_UNDER_50)
            ->where('tagOptions', TripRoute::TAGS));

    $this->get(route('trips.routes.index', ['length' => TripRoute::LENGTH_50_TO_150]))
        ->assertInertia(fn ($page) => $page->has('routes', 1)->where('routes.0.title', 'Media'));

    $this->get(route('trips.routes.index', ['length' => TripRoute::LENGTH_OVER_150]))
        ->assertInertia(fn ($page) => $page->has('routes', 1)->where('routes.0.title', 'Larga'));

    $this->get(route('trips.routes.index', ['tags' => ['curvas']]))
        ->assertInertia(fn ($page) => $page
            ->has('routes', 1)
            ->where('routes.0.title', 'Media')
            ->where('tags', ['curvas']));

    $this->get(route('trips.routes.index', ['tags' => ['curvas', 'miradores']]))
        ->assertInertia(fn ($page) => $page->has('routes', 1)->where('routes.0.title', 'Media'));

    $this->get(route('trips.routes.index', ['tags' => ['curvas', 'costa']]))
        ->assertInertia(fn ($page) => $page->has('routes', 0));

    $this->get(route('trips.routes.index', ['length' => 'invalida']))->assertSessionHasErrors('length');
    $this->get(route('trips.routes.index', ['tags' => ['inventada']]))->assertSessionHasErrors('tags.0');
});
