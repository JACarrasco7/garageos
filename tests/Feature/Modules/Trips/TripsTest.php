<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Identity\Models\Garage;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
    actingAs(User::factory()->create())->post(route('trips.meetups.attend', $meetup))->assertSessionHas('success');
    expect($meetup->attendees()->count())->toBe(2)
        ->and($meetup->waitlist()->count())->toBe(1);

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

test('una cuenta sin verificar lee una ruta pública pero no puede comentarla', function () {
    $trip = TripRoute::create([...$this->route, 'user_id' => $this->owner->id]);
    $unverified = User::factory()->unverified()->create();

    actingAs($unverified)->get(route('trips.routes.show', $trip))->assertOk();
    actingAs($unverified)->post(route('community.comments.store', ['type' => 'route', 'id' => $trip->id]), [
        'body' => 'Comentario sin verificar.',
    ])->assertRedirect(route('verification.notice'));

    expect(Comment::count())->toBe(0);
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

test('flujo completo de fotos de una quedada: subir, ver, borrar y no puede quien no debe', function () {
    actingAs($this->owner)->post(route('trips.meetups.store'), $this->meetup)->assertSessionHasNoErrors();
    $meetup = Meetup::sole();
    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('success');

    $this->travel(2)->weeks();

    actingAs($this->guest)->get(route('trips.meetups.show', $meetup))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Trips/MeetupShow')
            ->where('meetup.past', true)
            ->where('meetup.canUploadPhotos', true)
            ->has('meetup.photos', 0));

    actingAs($this->guest)->post(route('trips.meetups.photos.store', $meetup), [
        'photos' => [UploadedFile::fake()->image('quedada.jpg')],
    ])->assertSessionHasNoErrors();
    $photo = ForumPhoto::sole();
    Storage::disk('local')->assertExists($photo->file_path);

    actingAs($this->guest)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page->has('meetup.photos', 1)
            ->where('meetup.photos.0.id', $photo->id)
            ->where('meetup.photos.0.mine', true)
            ->where('meetup.photosLeft', 2));
    $this->get(route('community.photos.show', $photo))->assertOk();

    $stranger = User::factory()->create();
    actingAs($stranger)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page->has('meetup.photos', 1)
            ->where('meetup.photos.0.mine', false)
            ->where('meetup.canUploadPhotos', false));
    actingAs($stranger)->post(route('trips.meetups.photos.store', $meetup), [
        'photos' => [UploadedFile::fake()->image('intrusa.jpg')],
    ])->assertForbidden();
    actingAs($stranger)->delete(route('community.photos.destroy', $photo))->assertForbidden();
    expect(ForumPhoto::count())->toBe(1);

    $path = $photo->file_path;
    actingAs($this->guest)->delete(route('community.photos.destroy', $photo))
        ->assertSessionHas('success', 'Foto borrada.');
    expect(ForumPhoto::count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
    actingAs($this->guest)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page->has('meetup.photos', 0));
});

test('en una quedada pasada el organizador puede borrar fotos de los asistentes, pero un ajeno o sin sesión no', function () {
    $past = Meetup::create([
        ...$this->meetup, 'user_id' => $this->owner->id, 'title' => 'Quedada pasada', 'city' => 'Huelva',
        'starts_at' => now()->subDay(),
    ]);
    $past->attendees()->attach([$this->owner->id, $this->guest->id]);
    $stranger = User::factory()->create();

    actingAs($this->guest)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('asistente.jpg')],
    ])->assertSessionHasNoErrors();
    $guestPhoto = ForumPhoto::sole();

    actingAs($this->owner)->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('organizador.jpg')],
    ])->assertSessionHasNoErrors();
    $ownerPhoto = ForumPhoto::whereKeyNot($guestPhoto->id)->sole();

    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->delete(route('community.photos.destroy', $guestPhoto))->assertRedirect(route('login'));

    actingAs($stranger)->delete(route('community.photos.destroy', $guestPhoto))->assertForbidden();
    actingAs($this->guest)->delete(route('community.photos.destroy', $ownerPhoto))->assertForbidden();
    expect(ForumPhoto::count())->toBe(2);

    actingAs($this->owner)->delete(route('community.photos.destroy', $guestPhoto))
        ->assertSessionHas('success', 'Foto borrada.');
    expect(ForumPhoto::find($guestPhoto->id))->toBeNull();

    actingAs($this->owner)->delete(route('community.photos.destroy', $ownerPhoto))
        ->assertSessionHas('success', 'Foto borrada.');
    expect(ForumPhoto::count())->toBe(0);
});

test('las fotos de una quedada rechazan formatos no permitidos y las que pasan de 20 MB', function () {
    $past = Meetup::create([
        ...$this->meetup, 'user_id' => $this->owner->id, 'title' => 'Quedada pasada', 'city' => 'Huelva',
        'starts_at' => now()->subDay(),
    ]);
    $past->attendees()->attach($this->owner->id);
    actingAs($this->owner);

    $this->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('animada.gif')],
    ])->assertSessionHasErrors('photos.0');

    $this->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf')],
    ])->assertSessionHasErrors('photos.0');

    $this->post(route('trips.meetups.photos.store', $past), [
        'photos' => [UploadedFile::fake()->image('grande.jpg')->size(20481)],
    ])->assertSessionHasErrors('photos.0');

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

function clubCarParaQuedada(User $user, string $brand = 'Seat', string $model = 'Ibiza'): ClubCar
{
    $vehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $user->id])->id,
        'brand' => $brand,
        'model' => $model,
    ]);

    return ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $user->id])->load('vehicle');
}

test('un apuntado elige su coche del club y se ve en la ficha', function () {
    $meetup = Meetup::create([...$this->meetup, 'user_id' => $this->owner->id]);
    $car = clubCarParaQuedada($this->guest, 'Alfa Romeo', 'Brera');

    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => $car->id])
        ->assertSessionHasNoErrors()->assertSessionHas('success');

    actingAs($this->guest)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.attendees.0.name', $this->guest->shortName())
            ->where('meetup.attendees.0.car.id', $car->id)
            ->where('meetup.attendees.0.car.name', 'Alfa Romeo Brera')
            ->where('meetup.attendees.0.car.url', route('club.show', $car))
            ->where('meetup.carsGoing.0.name', 'Alfa Romeo Brera')
            ->where('meetup.myCarId', $car->id)
            ->has('meetup.myCars', 1))
        ->assertDontSee([$car->vehicle->plate, $car->vehicle->vin]);

    $other = clubCarParaQuedada($this->guest, 'Seat', 'Ibiza');
    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => $other->id])
        ->assertSessionHasNoErrors()->assertSessionHas('success', 'Coche guardado.');
    expect($meetup->attendees()->where('users.id', $this->guest->id)->first()->pivot->club_car_id)->toBe($other->id);

    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => null])
        ->assertSessionHasNoErrors();
    expect($meetup->attendees()->where('users.id', $this->guest->id)->first()->pivot->club_car_id)->toBeNull();
});

test('solo se elige un coche propio publicado y no oculto', function () {
    $meetup = Meetup::create([...$this->meetup, 'user_id' => $this->owner->id]);
    $own = clubCarParaQuedada($this->guest, 'Seat', 'Ibiza');
    $foreign = clubCarParaQuedada($this->owner, 'BMW', 'E30');
    $hidden = clubCarParaQuedada($this->guest, 'Audi', 'A4');
    $hidden->forceFill(['hidden_at' => now()])->save();

    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => $own->id])->assertSessionHasNoErrors();

    foreach ([$foreign->id, $hidden->id, 999999] as $invalidId) {
        actingAs($this->guest)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => $invalidId])
            ->assertSessionHasErrors(['club_car_id' => 'Elige un coche tuyo que esté publicado en el club.']);
    }

    expect($meetup->attendees()->where('users.id', $this->guest->id)->first()->pivot->club_car_id)->toBe($own->id);

    $stranger = User::factory()->create();
    actingAs($stranger)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => $own->id])
        ->assertSessionHasErrors('club_car_id');
    expect($meetup->attendees()->where('users.id', $stranger->id)->exists())->toBeFalse();
});

test('si el coche se oculta o se quita del club, deja de mostrarse y la persona sigue apuntada', function () {
    $meetup = Meetup::create([...$this->meetup, 'user_id' => $this->owner->id]);
    $car = clubCarParaQuedada($this->guest, 'Alfa Romeo', 'Brera');

    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => $car->id])->assertSessionHasNoErrors();

    $car->forceFill(['hidden_at' => now()])->save();

    actingAs($this->guest)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.going', true)
            ->where('meetup.attendees.0.name', $this->guest->shortName())
            ->where('meetup.attendees.0.car', null)
            ->has('meetup.carsGoing', 0)
            ->where('meetup.myCars', [])
            ->where('meetup.myCarId', null))
        ->assertDontSee('Alfa Romeo Brera');

    $car->forceFill(['hidden_at' => null])->save();
    $car->delete();

    expect($meetup->attendees()->where('users.id', $this->guest->id)->first()->pivot->club_car_id)->toBeNull();
    actingAs($this->owner)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.attendees.0.name', $this->guest->shortName())
            ->where('meetup.attendees.0.car', null)
            ->has('meetup.carsGoing', 0))
        ->assertDontSee('Alfa Romeo Brera');
});

test('la quedada y la ruta enseñan solo el nombre corto de su autor y de los apuntados', function () {
    $owner = User::factory()->create(['name' => 'Ana Dueña']);
    $guest = User::factory()->create(['name' => 'Beto Otro']);
    $meetup = Meetup::create([...$this->meetup, 'user_id' => $owner->id]);

    actingAs($guest)->post(route('trips.meetups.attend', $meetup))->assertSessionHasNoErrors();
    actingAs($guest)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.author', 'Ana')
            ->where('meetup.attendees.0.name', 'Beto'))
        ->assertDontSee('Ana Dueña');

    actingAs($owner)->post(route('trips.routes.store'), $this->route)->assertSessionHasNoErrors();
    $route = TripRoute::sole();

    actingAs($guest)->get(route('trips.routes.show', $route))
        ->assertInertia(fn ($page) => $page->where('trip.author', 'Ana'))
        ->assertDontSee('Ana Dueña');
});

test('al desapuntarse se pierde el coche elegido', function () {
    $meetup = Meetup::create([...$this->meetup, 'user_id' => $this->owner->id]);
    $car = clubCarParaQuedada($this->guest);

    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => $car->id])->assertSessionHasNoErrors();
    actingAs($this->guest)->delete(route('trips.meetups.leave', $meetup))->assertSessionHas('success');

    expect($meetup->attendees()->count())->toBe(0);

    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup))->assertSessionHasNoErrors();

    expect($meetup->attendees()->where('users.id', $this->guest->id)->first()->pivot->club_car_id)->toBeNull();
    actingAs($this->guest)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.attendees.0.car', null)
            ->has('meetup.carsGoing', 0));
});

test('sin coches publicados ofrece publicar uno en el club', function () {
    $meetup = Meetup::create([...$this->meetup, 'user_id' => $this->owner->id]);
    $vehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->guest->id])->id,
    ]);

    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup))->assertSessionHasNoErrors();

    actingAs($this->guest)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.myCars', [])
            ->where('meetup.myCarId', null)
            ->where('meetup.publishCarUrl', route('club.edit', $vehicle)));
});

test('no se cambia el coche si la quedada ya paso o esta cancelada', function () {
    $car = clubCarParaQuedada($this->guest, 'Alfa Romeo', 'Brera');
    $other = clubCarParaQuedada($this->guest, 'Seat', 'Ibiza');
    $past = Meetup::create([...$this->meetup, 'user_id' => $this->owner->id, 'starts_at' => now()->subDay()]);
    $cancelled = Meetup::create([...$this->meetup, 'user_id' => $this->owner->id, 'cancelled_at' => now()]);

    actingAs($this->guest)->post(route('trips.meetups.attend', $past), ['club_car_id' => $car->id])->assertSessionHas('error');

    $cancelled->attendees()->attach($this->guest->id, ['club_car_id' => $car->id]);
    actingAs($this->guest)->post(route('trips.meetups.attend', $cancelled), ['club_car_id' => $other->id])->assertSessionHas('error');

    expect($past->attendees()->count())->toBe(0)
        ->and($cancelled->attendees()->where('users.id', $this->guest->id)->first()->pivot->club_car_id)->toBe($car->id);
});

test('el autor sube hasta ocho fotos a su ruta y las borra, y otro no puede', function () {
    actingAs($this->owner)->post(route('trips.routes.store'), $this->route)->assertSessionHasNoErrors();
    $trip = TripRoute::sole();

    auth()->logout();
    $this->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertRedirect(route('login'));

    actingAs($this->guest)->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertForbidden();

    actingAs($this->owner)->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('a.gif')],
    ])->assertSessionHasErrors('photos.0');
    actingAs($this->owner)->post(route('trips.routes.photos.store', $trip), [])->assertSessionHasErrors('photos');

    actingAs($this->owner)->post(route('trips.routes.photos.store', $trip), [
        'photos' => array_map(fn (int $i) => UploadedFile::fake()->image("f{$i}.jpg"), range(1, 8)),
    ])->assertSessionHasNoErrors();
    expect($trip->photos()->count())->toBe(8);
    Storage::disk('local')->assertExists(ForumPhoto::first()->file_path);

    actingAs($this->owner)->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('extra.jpg')],
    ])->assertSessionHasErrors('photos');
    expect($trip->photos()->count())->toBe(8);

    actingAs($this->owner)->get(route('trips.routes.show', $trip))->assertInertia(fn ($page) => $page
        ->where('trip.canUploadPhotos', true)
        ->where('trip.photosLeft', 0)
        ->where('trip.photoLimit', 8)
        ->has('trip.photos', 8)
        ->where('trip.photos.0.mine', true));

    auth()->logout();
    $this->get(route('trips.routes.show', $trip))->assertInertia(fn ($page) => $page
        ->where('trip.canUploadPhotos', false)
        ->where('trip.mine', false)
        ->has('trip.photos', 8)
        ->missing('trip.photos.0.mine'));

    actingAs($this->guest)->get(route('trips.routes.show', $trip))->assertInertia(fn ($page) => $page
        ->where('trip.canUploadPhotos', false)
        ->has('trip.photos', 8)
        ->where('trip.photos.0.mine', false));

    $photo = ForumPhoto::first();
    $path = $photo->file_path;
    actingAs($this->guest)->delete(route('community.photos.destroy', $photo))->assertForbidden();
    actingAs($this->owner)->delete(route('community.photos.destroy', $photo))->assertSessionHasNoErrors();
    expect(ForumPhoto::find($photo->id))->toBeNull();
    Storage::disk('local')->assertMissing($path);
});

test('las fotos de una ruta oculta no se sirven a terceros', function () {
    actingAs($this->owner)->post(route('trips.routes.store'), $this->route)->assertSessionHasNoErrors();
    $trip = TripRoute::sole();
    actingAs($this->owner)->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertSessionHasNoErrors();
    $photo = ForumPhoto::sole();
    $url = route('community.photos.show', $photo);

    $this->get($url)->assertOk();

    actingAs($this->guest)->post(route('community.reports.store'), [
        'type' => 'photo', 'id' => $photo->id, 'reason' => 'No corresponde',
    ])->assertSessionHasNoErrors();

    $trip->forceFill(['hidden_at' => now()])->save();
    $this->get($url)->assertNotFound();
    actingAs($this->guest)->get($url)->assertNotFound();
    actingAs($this->owner)->get($url)->assertNotFound();
    actingAs($this->guest)->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('b.jpg')],
    ])->assertNotFound();
    actingAs($this->owner)->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('c.jpg')],
    ])->assertNotFound();

    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($moderator)->get($url)->assertOk();
    actingAs($moderator)->get(route('trips.routes.show', $trip))->assertInertia(fn ($page) => $page->has('trip.photos', 1));
    actingAs($moderator)->get(route('community.reports.index'))->assertInertia(fn ($page) => $page
        ->has('reports', 1)
        ->where('reports.0.title', 'Foto en la ruta Vuelta a la sierra'));
});

test('borrar una ruta borra sus fotos y sus ficheros', function () {
    actingAs($this->owner)->post(route('trips.routes.store'), $this->route)->assertSessionHasNoErrors();
    $trip = TripRoute::sole();
    actingAs($this->owner)->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ])->assertSessionHasNoErrors();
    $paths = ForumPhoto::pluck('file_path')->all();
    expect($paths)->toHaveCount(2);

    foreach ($paths as $path) {
        Storage::disk('local')->assertExists($path);
    }

    actingAs($this->owner)->delete(route('trips.routes.destroy', $trip))->assertSessionHas('success');

    expect(TripRoute::find($trip->id))->toBeNull()
        ->and(ForumPhoto::count())->toBe(0);

    foreach ($paths as $path) {
        Storage::disk('local')->assertMissing($path);
    }
});

test('la lista de rutas usa la primera foto visible como portada y no enseña las ocultas', function () {
    $withPhotos = TripRoute::create([...$this->route, 'user_id' => $this->owner->id]);
    $onlyHidden = TripRoute::create([...$this->route, 'title' => 'Solo oculta', 'user_id' => $this->owner->id]);
    $noPhotos = TripRoute::create([...$this->route, 'title' => 'Sin fotos', 'user_id' => $this->owner->id]);

    actingAs($this->owner)->post(route('trips.routes.photos.store', $withPhotos), [
        'photos' => [UploadedFile::fake()->image('primera.jpg'), UploadedFile::fake()->image('segunda.jpg')],
    ])->assertSessionHasNoErrors();
    actingAs($this->owner)->post(route('trips.routes.photos.store', $onlyHidden), [
        'photos' => [UploadedFile::fake()->image('oculta.jpg')],
    ])->assertSessionHasNoErrors();

    [$first, $second] = $withPhotos->photos()->get()->all();
    $first->forceFill(['hidden_at' => now()])->save();
    $onlyHidden->photos()->first()->forceFill(['hidden_at' => now()])->save();

    $withPhotos->forceFill(['created_at' => now()->subMinutes(2)])->save();
    $onlyHidden->forceFill(['created_at' => now()->subMinute()])->save();

    $this->get(route('trips.routes.index'))->assertInertia(fn ($page) => $page
        ->has('routes', 3)
        ->where('routes.0.id', $noPhotos->id)
        ->where('routes.0.photo', null)
        ->where('routes.1.id', $onlyHidden->id)
        ->where('routes.1.photo', null)
        ->where('routes.2.id', $withPhotos->id)
        ->where('routes.2.photo', route('community.photos.show', $second)));
});

test('la portada de una ruta visible muestra su primera foto visible', function () {
    $trip = TripRoute::create([...$this->route, 'user_id' => $this->owner->id]);
    actingAs($this->owner)->post(route('trips.routes.photos.store', $trip), [
        'photos' => [UploadedFile::fake()->image('portada.jpg'), UploadedFile::fake()->image('otra.jpg')],
    ])->assertSessionHasNoErrors();
    $photos = $trip->photos()->get();

    $this->get(route('trips.routes.index'))->assertInertia(fn ($page) => $page
        ->where('routes.0.id', $trip->id)
        ->where('routes.0.photo', route('community.photos.show', $photos->first())));
});

test('la ficha de una quedada comparte título, día, hora y ciudad sin apuntados ni coches', function () {
    travelTo(CarbonImmutable::parse('2026-12-28 10:00'));
    $meetup = Meetup::create([
        ...$this->meetup,
        'title' => 'Desayuno y ruta',
        'city' => 'Aracena',
        'starts_at' => CarbonImmutable::parse('2027-01-09 09:30'),
        'user_id' => $this->owner->id,
    ]);
    $car = clubCarParaQuedada($this->guest, 'Alfa Romeo', 'Brera');
    actingAs($this->guest)->post(route('trips.meetups.attend', $meetup), ['club_car_id' => $car->id])
        ->assertSessionHasNoErrors();

    actingAs($this->guest)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.shareable', true)
            ->where('meetup.share_text', fn (string $text) => $text === 'Desayuno y ruta · sábado, 9 de enero, 09:30 · Aracena'
                && ! str_contains($text, $this->guest->name)
                && ! str_contains($text, 'Alfa Romeo Brera')));
});

test('una quedada cancelada u oculta no se comparte y sigue pidiendo cuenta', function () {
    $meetup = Meetup::create([...$this->meetup, 'user_id' => $this->owner->id]);

    auth()->logout();
    $this->get(route('trips.meetups.show', $meetup))->assertRedirect(route('login'));

    actingAs($this->owner)->post(route('trips.meetups.cancel', $meetup));
    actingAs($this->owner)->get(route('trips.meetups.show', $meetup))
        ->assertInertia(fn ($page) => $page->where('meetup.shareable', false));

    $hidden = Meetup::create([...$this->meetup, 'title' => 'Quedada oculta', 'user_id' => $this->owner->id]);
    $hidden->forceFill(['hidden_at' => now()])->save();

    actingAs($this->guest)->get(route('trips.meetups.show', $hidden))->assertNotFound();
    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    actingAs($moderator)->get(route('trips.meetups.show', $hidden))
        ->assertInertia(fn ($page) => $page
            ->where('meetup.cancelled', false)
            ->where('meetup.shareable', false));
});

test('la lista de quedadas dice cuántos van, marca completa, vas y la portada de las pasadas', function () {
    $full = Meetup::create([
        ...$this->meetup, 'title' => 'Llena', 'city' => 'Huelva', 'max_attendees' => 2,
        'starts_at' => now()->addDays(2), 'user_id' => $this->owner->id,
    ]);
    $full->attendees()->attach([$this->owner->id, $this->guest->id]);
    $open = Meetup::create([
        ...$this->meetup, 'title' => 'Abierta', 'max_attendees' => null,
        'starts_at' => now()->addDays(3), 'user_id' => $this->owner->id,
    ]);
    $open->attendees()->attach($this->guest->id);

    $pastWithPhotos = Meetup::create([
        ...$this->meetup, 'title' => 'Pasada con fotos', 'starts_at' => now()->subDay(), 'user_id' => $this->owner->id,
    ]);
    $pastWithPhotos->attendees()->attach($this->owner->id);
    actingAs($this->owner)->post(route('trips.meetups.photos.store', $pastWithPhotos), [
        'photos' => [UploadedFile::fake()->image('oculta.jpg'), UploadedFile::fake()->image('portada.jpg')],
    ])->assertSessionHasNoErrors();
    [$hiddenPhoto, $coverPhoto] = $pastWithPhotos->photos()->get()->all();
    $hiddenPhoto->forceFill(['hidden_at' => now()])->save();

    $pastOnlyHidden = Meetup::create([
        ...$this->meetup, 'title' => 'Pasada solo oculta', 'starts_at' => now()->subDays(2), 'user_id' => $this->owner->id,
    ]);
    $pastOnlyHidden->attendees()->attach($this->owner->id);
    actingAs($this->owner)->post(route('trips.meetups.photos.store', $pastOnlyHidden), [
        'photos' => [UploadedFile::fake()->image('oculta.jpg')],
    ])->assertSessionHasNoErrors();
    $pastOnlyHidden->photos()->first()->forceFill(['hidden_at' => now()])->save();

    $pastWithoutPhotos = Meetup::create([
        ...$this->meetup, 'title' => 'Pasada sin fotos', 'starts_at' => now()->subDays(3), 'user_id' => $this->owner->id,
    ]);

    actingAs($this->guest)->get(route('trips.meetups.index'))->assertInertia(fn ($page) => $page
        ->has('meetups', 2)
        ->where('meetups.0.id', $full->id)
        ->where('meetups.0.attendees_count', 2)
        ->where('meetups.0.max_attendees', 2)
        ->where('meetups.0.full', true)
        ->where('meetups.0.going', true)
        ->where('meetups.1.id', $open->id)
        ->where('meetups.1.attendees_count', 1)
        ->where('meetups.1.max_attendees', null)
        ->where('meetups.1.full', false)
        ->where('meetups.1.going', true));

    actingAs($this->owner)->get(route('trips.meetups.index'))->assertInertia(fn ($page) => $page
        ->where('meetups.0.going', true)
        ->where('meetups.1.going', false));

    actingAs($this->guest)->get(route('trips.meetups.index', ['tab' => 'past']))->assertInertia(fn ($page) => $page
        ->has('meetups', 3)
        ->where('meetups.0.id', $pastWithPhotos->id)
        ->where('meetups.0.photo', route('community.photos.show', $coverPhoto))
        ->where('meetups.1.id', $pastOnlyHidden->id)
        ->where('meetups.1.photo', null)
        ->where('meetups.2.id', $pastWithoutPhotos->id)
        ->where('meetups.2.photo', null));
});

test('la lista de quedadas con fotos no hace una consulta por cada quedada', function () {
    $this->actingAs($this->owner);

    $addPastMeetup = function (int $daysAgo): void {
        $meetup = Meetup::create([
            ...$this->meetup,
            'title' => "Pasada hace {$daysAgo} días",
            'starts_at' => now()->subDays($daysAgo),
            'user_id' => $this->owner->id,
        ]);
        $meetup->addPhotos([UploadedFile::fake()->image("foto-{$daysAgo}.jpg")], $this->owner->id);
    };

    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('trips.meetups.index', ['tab' => 'past']))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $addPastMeetup(1);
    $baseline = $queries();

    foreach (range(2, 6) as $daysAgo) {
        $addPastMeetup($daysAgo);
    }

    expect($queries())->toBe($baseline);
});

test('rutas y quedadas se buscan sin tildes ni mayúsculas y escapan los comodines', function () {
    $route = TripRoute::create([
        'user_id' => $this->owner->id, 'title' => 'Ruta por la Peña', 'region' => 'Cádiz',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    TripRoute::create([
        'user_id' => $this->owner->id, 'title' => 'Ruta 100% curvas', 'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    TripRoute::create([
        'user_id' => $this->owner->id, 'title' => 'Ruta 100 grados', 'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    $meetup = Meetup::create([
        ...$this->meetup, 'user_id' => $this->owner->id, 'title' => 'Quedada en Alcalá',
        'city' => 'Alcalá de Guadaíra', 'starts_at' => now()->addWeek(),
    ]);

    actingAs($this->owner);

    $this->get(route('trips.routes.index', ['search' => 'pena']))
        ->assertInertia(fn ($page) => $page->has('routes', 1)->where('routes.0.id', $route->id));
    $this->get(route('trips.routes.index', ['search' => 'CADIZ']))
        ->assertInertia(fn ($page) => $page->has('routes', 1)->where('routes.0.id', $route->id));
    $this->get(route('trips.routes.index', ['search' => '100%']))
        ->assertInertia(fn ($page) => $page->has('routes', 1)->where('routes.0.title', 'Ruta 100% curvas'));
    $this->get(route('trips.meetups.index', ['city' => 'alcala']))
        ->assertInertia(fn ($page) => $page->has('meetups', 1)->where('meetups.0.id', $meetup->id));
});
