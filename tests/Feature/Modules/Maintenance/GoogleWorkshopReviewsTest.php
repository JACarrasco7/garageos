<?php

use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('services.google_places.api_key', 'test-key');
    config()->set('services.google_places.daily_limit', 30);
});

function googleWorkshop(array $attributes = []): Workshop
{
    return Workshop::factory()->create([
        'name' => 'Talleres Pepe',
        'city' => 'Huelva',
        'province' => 'Huelva',
        'lat' => 37.3891,
        'lng' => -5.9845,
        'is_verified' => true,
        ...$attributes,
    ]);
}

function googlePlaceDetailsPayload(array $overrides = []): array
{
    return [
        'rating' => 4.6,
        'userRatingCount' => 128,
        'googleMapsUri' => 'https://maps.google.com/?cid=1',
        'reviews' => array_map(fn (int $i) => [
            'rating' => 5,
            'relativePublishTimeDescription' => 'hace 2 semanas',
            'text' => ['text' => "Reseña {$i}"],
            'authorAttribution' => [
                'displayName' => "Autor {$i}",
                'uri' => "https://maps.google.com/contrib/{$i}",
                'photoUri' => "https://lh3.googleusercontent.com/{$i}",
            ],
            'googleMapsUri' => "https://maps.google.com/review/{$i}",
        ], range(1, 7)),
        ...$overrides,
    ];
}

test('sin clave de Google no se llama a Google y la ficha oculta el botón', function () {
    config()->set('services.google_places.api_key', null);
    Http::fake();
    $workshop = googleWorkshop();

    $this->getJson(route('workshops.google-reviews', $workshop))
        ->assertStatus(503)
        ->assertJsonPath('message', 'Las reseñas de Google no están disponibles.');
    Http::assertNothingSent();

    $this->get(route('workshops.public.show', $workshop))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('googleReviewsEnabled', false));
});

test('una coincidencia lejana o con otro nombre no se acepta ni se guarda', function () {
    Http::fake([
        'places.googleapis.com/v1/places:searchText' => Http::response(['places' => [
            ['id' => 'lejano', 'displayName' => ['text' => 'Talleres Pepe'], 'location' => ['latitude' => 37.405, 'longitude' => -5.9845]],
            ['id' => 'otro-nombre', 'displayName' => ['text' => 'Frutería López'], 'location' => ['latitude' => 37.3892, 'longitude' => -5.9845]],
        ]]),
        'places.googleapis.com/v1/places/*' => Http::response(googlePlaceDetailsPayload()),
    ]);
    $workshop = googleWorkshop();

    $this->getJson(route('workshops.google-reviews', $workshop))
        ->assertNotFound()
        ->assertJsonPath('message', 'No hemos encontrado este taller en Google.');

    expect($workshop->fresh()->google_place_id)->toBeNull();
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'https://places.googleapis.com/v1/places:searchText'
        && $request->hasHeader('X-Goog-FieldMask', 'places.id,places.displayName,places.location')
        && $request['locationBias']['circle']['center']['latitude'] === 37.3891);
});

test('una coincidencia cercana con nombre parecido guarda solo el place_id', function () {
    Http::fake([
        'places.googleapis.com/v1/places:searchText' => Http::response(['places' => [
            ['id' => 'ChIJpepe', 'displayName' => ['text' => 'Talleres Pepe S.L.'], 'location' => ['latitude' => 37.3895, 'longitude' => -5.9843]],
        ]]),
        'places.googleapis.com/v1/places/*' => Http::response(googlePlaceDetailsPayload()),
    ]);
    $workshop = googleWorkshop(['rating' => 4, 'description' => 'De confianza']);

    $this->getJson(route('workshops.google-reviews', $workshop))
        ->assertOk()
        ->assertJsonPath('source', 'Google Maps')
        ->assertJsonPath('ordered_by', 'relevance')
        ->assertJsonPath('rating', 4.6)
        ->assertJsonPath('user_rating_count', 128)
        ->assertJsonPath('google_maps_uri', 'https://maps.google.com/?cid=1')
        ->assertJsonCount(5, 'reviews')
        ->assertJsonPath('reviews.0.author.name', 'Autor 1')
        ->assertJsonPath('reviews.0.author.photo_url', 'https://lh3.googleusercontent.com/1')
        ->assertJsonPath('reviews.0.author.profile_url', 'https://maps.google.com/contrib/1')
        ->assertJsonPath('reviews.0.relative_date', 'hace 2 semanas')
        ->assertJsonPath('reviews.0.url', 'https://maps.google.com/review/1')
        ->assertJsonPath('reviews.0.text', 'Reseña 1');

    $fresh = $workshop->fresh();
    $row = json_encode($fresh->getAttributes(), JSON_UNESCAPED_UNICODE);

    expect($fresh->google_place_id)->toBe('ChIJpepe')
        ->and($fresh->name)->toBe('Talleres Pepe')
        ->and($fresh->rating)->toBe(4)
        ->and($fresh->description)->toBe('De confianza')
        ->and(Workshop::count())->toBe(1)
        ->and($row)->not->toContain('Autor 1')
        ->and($row)->not->toContain('Reseña 1')
        ->and($row)->not->toContain('4.6');

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/places/ChIJpepe')
        && $request->hasHeader('X-Goog-FieldMask', 'rating,userRatingCount,reviews,googleMapsUri')
        && $request->hasHeader('X-Goog-Api-Key', 'test-key'));

    $this->get(route('workshops.public.show', $workshop))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('googleReviewsEnabled', true));
});

test('con place_id guardado solo pide los detalles y no vuelve a buscar', function () {
    Http::fake([
        'places.googleapis.com/v1/places/*' => Http::response(googlePlaceDetailsPayload()),
    ]);
    $workshop = googleWorkshop();
    $workshop->forceFill(['google_place_id' => 'ChIJguardado'])->save();

    $this->getJson(route('workshops.google-reviews', $workshop))
        ->assertOk()
        ->assertJsonCount(5, 'reviews');

    Http::assertSentCount(1);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'searchText'));
});

test('el tope diario global corta las consultas a Google', function () {
    config()->set('services.google_places.daily_limit', 2);
    Http::fake([
        'places.googleapis.com/v1/places/*' => Http::response(googlePlaceDetailsPayload()),
    ]);
    $workshops = collect(range(1, 3))->map(function (int $i) {
        $workshop = googleWorkshop();
        $workshop->forceFill(['google_place_id' => "ChIJ{$i}"])->save();

        return $workshop;
    });

    $this->getJson(route('workshops.google-reviews', $workshops[0]))->assertOk();
    $this->getJson(route('workshops.google-reviews', $workshops[1]))->assertOk();
    $this->getJson(route('workshops.google-reviews', $workshops[2]))
        ->assertStatus(429)
        ->assertJsonPath('message', 'Hoy ya no podemos consultar más reseñas de Google. Inténtalo mañana.');

    Http::assertSentCount(2);
});

test('si Google falla la ficha sigue funcionando y el aviso es claro', function () {
    Http::fake([
        'places.googleapis.com/v1/places/*' => Http::response(['error' => ['message' => 'boom']], 500),
    ]);
    $workshop = googleWorkshop();
    $workshop->forceFill(['google_place_id' => 'ChIJroto'])->save();

    $this->get(route('workshops.public.show', $workshop))->assertOk();

    $this->getJson(route('workshops.google-reviews', $workshop))
        ->assertStatus(502)
        ->assertJsonPath('message', 'Google no ha respondido. Inténtalo un poco más tarde.');
});

test('un taller sin publicar no consulta Google', function () {
    Http::fake();
    $workshop = googleWorkshop(['is_verified' => false, 'user_id' => null]);

    $this->getJson(route('workshops.google-reviews', $workshop))->assertNotFound();
    Http::assertNothingSent();
});
