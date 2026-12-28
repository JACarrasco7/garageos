<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    Storage::fake('local');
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

test('el calendario de una quedada se descarga en ics con su zona horaria y no en canceladas', function () {
    actingAs($this->owner)->post(route('trips.meetups.store'), [
        ...$this->meetup,
        'title' => 'Desayuno, ruta; y más',
        'starts_at' => now()->addDays(10)->setTime(9, 30)->format('Y-m-d H:i'),
    ])->assertSessionHasNoErrors();
    $meetup = Meetup::sole();

    $response = actingAs($this->guest)->get(route('trips.meetups.ics', $meetup))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
    expect((string) $response->headers->get('Content-Disposition'))
        ->toContain('attachment')
        ->toContain('desayuno-ruta-y-mas.ics');

    expect($response->getContent())
        ->toContain("BEGIN:VCALENDAR\r\n")
        ->toContain('BEGIN:VTIMEZONE')
        ->toContain('TZID:Europe/Madrid')
        ->toContain('BEGIN:VEVENT')
        ->toContain('UID:meetup-'.$meetup->id.'@garageos')
        ->toContain('DTSTART;TZID=Europe/Madrid:'.$meetup->starts_at->format('Ymd\THis'))
        ->toContain('SUMMARY:Desayuno\, ruta\; y más')
        ->toContain('LOCATION:Plaza Alta\, Aracena')
        ->toContain('URL:'.route('trips.meetups.show', $meetup))
        ->toContain("END:VCALENDAR\r\n");

    auth()->logout();
    $this->get(route('trips.meetups.ics', $meetup))->assertRedirect(route('login'));

    actingAs($this->owner)->post(route('trips.meetups.cancel', $meetup))->assertSessionHas('success');
    actingAs($this->guest)->get(route('trips.meetups.ics', $meetup))->assertNotFound();

    $hidden = Meetup::create([
        ...$this->meetup, 'user_id' => $this->owner->id, 'title' => 'Oculta', 'starts_at' => now()->addDays(5),
    ]);
    $hidden->forceFill(['hidden_at' => now()])->save();
    actingAs($this->guest)->get(route('trips.meetups.ics', $hidden))->assertNotFound();

    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($moderator)->get(route('trips.meetups.ics', $hidden))->assertOk();
});

test('las quedadas se filtran por ciudad y tienen pestaña de pasadas', function () {
    $base = ['description' => 'Salida', 'place' => 'Plaza', 'max_attendees' => null, 'user_id' => $this->owner->id];
    Meetup::create([...$base, 'title' => 'Próxima en Huelva', 'city' => 'Huelva', 'starts_at' => now()->addDays(3)]);
    Meetup::create([...$base, 'title' => 'Próxima en Aracena', 'city' => 'Aracena', 'starts_at' => now()->addDays(5)]);
    $past = Meetup::create([...$base, 'title' => 'Pasada en Huelva', 'city' => 'Huelva', 'starts_at' => now()->subDays(2)]);
    Meetup::create([...$base, 'title' => 'Cancelada', 'city' => 'Huelva', 'starts_at' => now()->addDays(7), 'cancelled_at' => now()]);
    $hidden = Meetup::create([...$base, 'title' => 'Oculta', 'city' => 'Huelva', 'starts_at' => now()->addDays(8)]);
    $hidden->forceFill(['hidden_at' => now()])->save();

    actingAs($this->guest);

    $this->get(route('trips.meetups.index'))->assertInertia(fn ($page) => $page
        ->where('tab', 'upcoming')
        ->where('city', null)
        ->has('meetups', 2)
        ->where('meetups.0.title', 'Próxima en Huelva')
        ->where('meetups.1.title', 'Próxima en Aracena')
        ->where('cityOptions', ['Aracena', 'Huelva']));

    $this->get(route('trips.meetups.index', ['city' => 'huelva']))->assertInertia(fn ($page) => $page
        ->where('city', 'huelva')
        ->has('meetups', 1)
        ->where('meetups.0.title', 'Próxima en Huelva'));

    $this->get(route('trips.meetups.index', ['city' => 'Arac']))->assertInertia(fn ($page) => $page
        ->has('meetups', 1)
        ->where('meetups.0.title', 'Próxima en Aracena'));

    $this->get(route('trips.meetups.index', ['tab' => 'past']))->assertInertia(fn ($page) => $page
        ->where('tab', 'past')
        ->has('meetups', 1)
        ->where('meetups.0.title', 'Pasada en Huelva'));

    $this->get(route('trips.meetups.index', ['tab' => 'past', 'city' => 'Huelva']))->assertInertia(fn ($page) => $page
        ->has('meetups', 1)
        ->where('meetups.0.id', $past->id));

    $this->get(route('trips.meetups.index', ['tab' => 'past', 'city' => 'Aracena']))->assertInertia(fn ($page) => $page->has('meetups', 0));

    $this->get(route('trips.meetups.index', ['tab' => 'otra']))->assertSessionHasErrors('tab');
    $this->get(route('trips.meetups.index', ['city' => ['Huelva']]))->assertSessionHasErrors('city');
});

test('solo los que fueron suben hasta tres fotos cada uno en una quedada pasada', function () {
    $past = Meetup::create([
        ...$this->meetup, 'user_id' => $this->owner->id, 'title' => 'Quedada pasada', 'city' => 'Huelva',
        'starts_at' => now()->subDay(),
    ]);
    $past->attendees()->attach([$this->owner->id, $this->guest->id]);
    $intruder = User::factory()->create();

    $this->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertRedirect(route('login'));

    actingAs($intruder)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertForbidden();

    $future = Meetup::create([
        ...$this->meetup, 'user_id' => $this->owner->id, 'title' => 'Futura', 'city' => 'Huelva', 'starts_at' => now()->addDay(),
    ]);
    $future->attendees()->attach($this->owner->id);
    actingAs($this->owner)->post(route('trips.meetups.photos.store', $future), [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertForbidden();

    actingAs($this->guest)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ])->assertSessionHasNoErrors();
    expect($past->photos()->count())->toBe(2)
        ->and($past->photos()->where('user_id', $this->guest->id)->count())->toBe(2);
    Storage::disk('local')->assertExists(ForumPhoto::first()->file_path);

    actingAs($this->guest)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('c.png')],
    ])->assertSessionHasNoErrors();
    actingAs($this->guest)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('d.jpg')],
    ])->assertSessionHasErrors('photos');
    expect($past->photos()->where('user_id', $this->guest->id)->count())->toBe(3);

    actingAs($this->owner)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('e.jpg')],
    ])->assertSessionHasNoErrors();
    expect($past->photos()->count())->toBe(4);

    actingAs($this->owner)->post(route('trips.meetups.photos.store', $past), [
        'photos' => array_fill(0, 4, UploadedFile::fake()->image('x.jpg')),
    ])->assertSessionHasErrors('photos');
    expect($past->photos()->count())->toBe(4);

    actingAs($this->guest)->get(route('trips.meetups.show', $past))->assertInertia(fn ($page) => $page
        ->where('meetup.past', true)
        ->where('meetup.canUploadPhotos', true)
        ->where('meetup.photosLeft', 0)
        ->where('meetup.photoLimit', 3)
        ->has('meetup.photos', 4)
        ->where('meetup.photos.0.mine', true)
        ->where('meetup.photos.3.mine', false));

    actingAs($intruder)->get(route('trips.meetups.show', $past))->assertInertia(fn ($page) => $page
        ->where('meetup.canUploadPhotos', false)
        ->has('meetup.photos', 4));

    $past->forceFill(['cancelled_at' => now()])->save();
    actingAs($this->owner)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('f.jpg')],
    ])->assertForbidden();

    $hidden = Meetup::create([
        ...$this->meetup, 'user_id' => $intruder->id, 'title' => 'Oculta', 'city' => 'Huelva', 'starts_at' => now()->subDay(),
    ]);
    $hidden->attendees()->attach($intruder->id);
    $hidden->forceFill(['hidden_at' => now()])->save();
    actingAs($intruder)->post(route('trips.meetups.photos.store', $hidden), [
        'photos' => [UploadedFile::fake()->image('g.jpg')],
    ])->assertNotFound();
});

test('las fotos de una quedada se denuncian, moderan y no las borra cualquiera', function () {
    $past = Meetup::create([
        ...$this->meetup, 'user_id' => $this->owner->id, 'title' => 'Quedada con fotos', 'city' => 'Huelva',
        'starts_at' => now()->subDay(),
    ]);
    $past->attendees()->attach([$this->owner->id, $this->guest->id]);
    $viewer = User::factory()->create();
    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));

    actingAs($this->guest)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertSessionHasNoErrors();
    actingAs($this->owner)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('b.jpg')],
    ])->assertSessionHasNoErrors();
    [$guestPhoto, $ownerPhoto] = ForumPhoto::orderBy('id')->get()->all();

    actingAs($viewer)->post(route('community.reports.store'), [
        'type' => 'photo', 'id' => $guestPhoto->id, 'reason' => 'No corresponde',
    ])->assertSessionHasNoErrors();
    actingAs($viewer)->post(route('community.reports.store'), [
        'type' => 'photo', 'id' => $guestPhoto->id, 'reason' => 'Otra vez',
    ]);
    expect(ContentReport::where('reportable_type', ForumPhoto::class)->count())->toBe(1);

    actingAs($this->owner)->get(route('community.reports.index'))->assertForbidden();
    actingAs($this->owner)->put(route('community.visibility', ['type' => 'photo', 'id' => $guestPhoto->id]), ['hidden' => true])
        ->assertForbidden();

    actingAs($moderator)->get(route('community.reports.index'))->assertInertia(fn ($page) => $page
        ->has('reports', 1)
        ->where('reports.0.type', 'photo')
        ->where('reports.0.title', 'Foto en la quedada Quedada con fotos')
        ->where('reports.0.body', null)
        ->where('reports.0.author', $this->guest->name)
        ->where('reports.0.url', route('community.photos.show', $guestPhoto)));

    actingAs($moderator)->put(route('community.visibility', ['type' => 'photo', 'id' => $guestPhoto->id]), ['hidden' => true])
        ->assertSessionHas('success', 'Oculto para todos.');
    expect($guestPhoto->fresh()->hidden_at)->not->toBeNull()
        ->and(ContentReport::whereNull('resolved_at')->count())->toBe(0);

    actingAs($viewer)->get(route('community.photos.show', $guestPhoto))->assertNotFound();
    actingAs($moderator)->get(route('community.photos.show', $guestPhoto))->assertOk();
    actingAs($viewer)->get(route('trips.meetups.show', $past))->assertInertia(fn ($page) => $page->has('meetup.photos', 1));
    actingAs($moderator)->get(route('trips.meetups.show', $past))->assertInertia(fn ($page) => $page
        ->has('meetup.photos', 2)
        ->where('meetup.photos.0.hidden', true));

    actingAs($viewer)->post(route('community.reports.store'), [
        'type' => 'photo', 'id' => $guestPhoto->id, 'reason' => 'Otra',
    ])->assertNotFound();

    actingAs($moderator)->put(route('community.visibility', ['type' => 'photo', 'id' => $guestPhoto->id]), ['hidden' => false]);
    actingAs($viewer)->get(route('trips.meetups.show', $past))->assertInertia(fn ($page) => $page
        ->has('meetup.photos', 2)
        ->where('meetup.photos.0.mine', false));

    actingAs($viewer)->delete(route('community.photos.destroy', $guestPhoto))->assertForbidden();
    actingAs($this->guest)->delete(route('community.photos.destroy', $ownerPhoto))->assertForbidden();

    $path = $guestPhoto->file_path;
    actingAs($this->guest)->delete(route('community.photos.destroy', $guestPhoto))->assertSessionHasNoErrors();
    expect(ForumPhoto::find($guestPhoto->id))->toBeNull()
        ->and(ContentReport::where('reportable_type', ForumPhoto::class)->count())->toBe(0);
    Storage::disk('local')->assertMissing($path);

    actingAs($this->owner)->delete(route('community.photos.destroy', $ownerPhoto))->assertSessionHasNoErrors();
    expect(ForumPhoto::count())->toBe(0);
});

test('el día antes se avisa en la app a los apuntados, organizador incluido, de las quedadas de mañana', function () {
    Mail::fake();

    $meetup = Meetup::create([
        ...$this->meetup,
        'user_id' => $this->owner->id,
        'title' => 'Ruta de mañana',
        'starts_at' => now()->addDay()->setTime(9, 30),
    ]);
    $meetup->attendees()->attach($this->guest->id);

    $otherDay = Meetup::create([
        ...$this->meetup,
        'user_id' => $this->owner->id,
        'title' => 'Pasado mañana',
        'starts_at' => now()->addDays(2)->setTime(9, 30),
    ]);
    $otherDay->attendees()->attach($this->guest->id);

    $today = Meetup::create([
        ...$this->meetup,
        'user_id' => $this->owner->id,
        'title' => 'Hoy',
        'starts_at' => now()->startOfDay()->setTime(0, 5),
    ]);
    $today->attendees()->attach($this->guest->id);

    $this->artisan('meetups:remind')->assertSuccessful();

    $notifications = Notification::where('type', 'comunidad')->get();
    expect($notifications)->toHaveCount(2)
        ->and($notifications->pluck('user_id')->sort()->values()->all())
        ->toBe(collect([$this->owner->id, $this->guest->id])->sort()->values()->all())
        ->and($notifications->every(fn (Notification $notification) => $notification->channel === 'in_app'
            && $notification->body === 'Ruta de mañana'
            && $notification->data['url'] === route('trips.meetups.show', $meetup, false)))->toBeTrue();

    Mail::assertNothingSent();
});

test('el recordatorio de quedadas usa el día de Europe/Madrid', function () {
    travelTo(CarbonImmutable::parse('2026-07-10 23:30', 'UTC'));

    $tomorrow = Meetup::create([
        ...$this->meetup,
        'user_id' => $this->owner->id,
        'title' => 'Mañana en Madrid',
        'starts_at' => '2026-07-12 00:30',
    ]);
    $tomorrow->attendees()->attach($this->guest->id);

    $madridToday = Meetup::create([
        ...$this->meetup,
        'user_id' => $this->owner->id,
        'title' => 'Todavía hoy en Madrid',
        'starts_at' => '2026-07-11 23:30',
    ]);
    $madridToday->attendees()->attach($this->guest->id);

    $this->artisan('meetups:remind')->assertSuccessful();

    expect(Notification::pluck('body')->unique()->values()->all())->toBe(['Mañana en Madrid'])
        ->and(Notification::count())->toBe(2);
});

test('el recordatorio no se repite, sí avisa de una fecha nueva y nada si se cancela, oculta o se borra alguien', function () {
    $meetup = Meetup::create([
        ...$this->meetup,
        'user_id' => $this->owner->id,
        'title' => 'Quedada recordada',
        'starts_at' => now()->addDay()->setTime(10, 0),
    ]);
    $leaver = User::factory()->create();
    $meetup->attendees()->attach([$this->owner->id, $this->guest->id, $leaver->id]);

    $cancelled = Meetup::create([
        ...$this->meetup,
        'user_id' => $this->owner->id,
        'title' => 'Cancelada',
        'starts_at' => now()->addDay()->setTime(11, 0),
        'cancelled_at' => now(),
    ]);
    $cancelled->attendees()->attach([$this->owner->id, $this->guest->id]);

    $hidden = Meetup::create([
        ...$this->meetup,
        'user_id' => $this->owner->id,
        'title' => 'Oculta',
        'starts_at' => now()->addDay()->setTime(12, 0),
    ]);
    $hidden->forceFill(['hidden_at' => now()])->save();
    $hidden->attendees()->attach([$this->owner->id, $this->guest->id]);

    actingAs($leaver)->delete(route('trips.meetups.leave', $meetup))->assertSessionHas('success');

    $this->artisan('meetups:remind')->assertSuccessful();
    $this->artisan('meetups:remind')->assertSuccessful();

    expect(Notification::count())->toBe(2)
        ->and(Notification::pluck('user_id')->sort()->values()->all())
        ->toBe(collect([$this->owner->id, $this->guest->id])->sort()->values()->all())
        ->and(Notification::pluck('body')->unique()->values()->all())->toBe(['Quedada recordada']);

    $meetup->update(['starts_at' => now()->addDays(8)->setTime(10, 0)]);
    travelTo(now()->addDays(7)->setTime(9, 0));
    $this->artisan('meetups:remind')->assertSuccessful();

    $newDate = now()->addDay()->toDateString();
    $newReminders = Notification::all()->filter(fn (Notification $notification) => ($notification->data['meetup_date'] ?? null) === $newDate);

    expect(Notification::count())->toBe(4)
        ->and($newReminders)->toHaveCount(2);
});

test('el recordatorio de quedadas está programado una vez al día', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => $event->description === 'recordatorio-quedadas');

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 9 * * *');
});
