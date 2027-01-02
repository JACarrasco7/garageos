<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Services\CommunitySearchService;
use App\Modules\Identity\Models\Garage;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

function communitySearchTopic(User $author, array $attributes, ?DateTimeInterface $when = null): ForumTopic
{
    $topic = ForumTopic::create([
        'user_id' => $author->id,
        'category' => 'general',
        'body' => 'Contenido del tema.',
        'last_activity_at' => $when ?? now(),
        ...$attributes,
    ]);

    if ($when !== null) {
        $topic->forceFill(['created_at' => $when])->save();
        $topic->refresh();
    }

    return $topic;
}

function communitySearchReply(ForumTopic $topic, User $author, string $body, ?DateTimeInterface $when = null): ForumReply
{
    $reply = $topic->replies()->create(['user_id' => $author->id, 'body' => $body]);

    if ($when !== null) {
        $reply->forceFill(['created_at' => $when])->save();
        $reply->refresh();
    }

    return $reply;
}

function communitySearchRoute(User $author, array $attributes = []): TripRoute
{
    return TripRoute::create([
        'user_id' => $author->id,
        'title' => 'Ruta de prueba',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
        ...$attributes,
    ]);
}

function communitySearchMeetup(User $author, array $attributes = []): Meetup
{
    return Meetup::create([
        'user_id' => $author->id,
        'title' => 'Quedada de prueba',
        'description' => 'Quedada de prueba.',
        'place' => 'Plaza Mayor',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
        ...$attributes,
    ]);
}

function communitySearchCar(User $author, array $vehicle = [], array $car = []): ClubCar
{
    $model = Vehicle::factory()->for(Garage::factory()->for($author))->create($vehicle);

    return ClubCar::create(['vehicle_id' => $model->id, 'user_id' => $author->id, ...$car]);
}

function communitySearchGroupItems($groups, string $type): Collection
{
    $group = collect($groups)->firstWhere('type', $type);

    return $group ? collect($group['items']) : collect();
}

beforeEach(function () {
    $this->viewer = User::factory()->create(['name' => 'Vera Vista']);
    $this->author = User::factory()->create(['name' => 'Ana Autora']);
});

test('el buscador pide cuenta, se enlaza desde la actividad y la URL guarda la búsqueda', function () {
    $this->get(route('community.search', ['q' => 'golf']))->assertRedirect(route('login'));

    $this->actingAs($this->viewer)
        ->get(route('community.search', ['q' => 'golf']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Community/Search')
            ->where('query', 'golf'));

    $activity = file_get_contents(resource_path('js/Pages/Community/Activity.vue'));
    expect($activity)->toContain("route('community.search')");
});

test('el buscador corta al pasar el límite de peticiones', function () {
    $this->actingAs($this->viewer);

    foreach (range(1, 30) as $ignored) {
        $this->get(route('community.search', ['q' => 'hola']))->assertOk();
    }

    $this->get(route('community.search', ['q' => 'hola']))->assertStatus(429);
});

test('busca en temas, respuestas, rutas, quedadas y coches del club sin distinguir mayúsculas', function () {
    communitySearchTopic($this->author, ['title' => 'Cambio de Aceite', 'body' => 'Tutorial paso a paso.']);
    communitySearchTopic($this->author, ['title' => 'Tema del embrague', 'body' => 'Ruido de la correa al arrancar.']);
    $replyTopic = communitySearchTopic($this->author, ['title' => 'Tema general', 'body' => 'Sin coincidencias.']);
    communitySearchReply($replyTopic, $this->author, 'Cambiar la bobina de encendido.');

    communitySearchRoute($this->author, ['title' => 'Ruta de la sierra', 'region' => 'Huelva', 'tags' => ['curvas']]);
    communitySearchMeetup($this->author, ['title' => 'Quedada de primavera', 'city' => 'Sevilla', 'place' => 'Plaza del Puerto']);
    communitySearchCar($this->author, ['brand' => 'Seat', 'model' => 'León', 'commercial_name' => 'FR Style']);

    $this->actingAs($this->viewer);

    $cases = [
        ['ACEITE', 'topics', 'Cambio de Aceite'],
        ['correa', 'topics', 'Tema del embrague'],
        ['bobina', 'replies', 'Tema general'],
        ['sierra', 'routes', 'Ruta de la sierra'],
        ['Huelva', 'routes', 'Ruta de la sierra'],
        ['CURVAS', 'routes', 'Ruta de la sierra'],
        ['primavera', 'meetups', 'Quedada de primavera'],
        ['sevilla', 'meetups', 'Quedada de primavera'],
        ['puerto', 'meetups', 'Quedada de primavera'],
        ['SEAT', 'cars', 'Seat León'],
        ['LEÓN', 'cars', 'Seat León'],
        ['style', 'cars', 'Seat León'],
    ];

    foreach ($cases as [$query, $type, $title]) {
        $this->get(route('community.search', ['q' => $query]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Community/Search')
                ->where('groups', fn ($groups) => communitySearchGroupItems($groups, $type)->pluck('title')->all() === [$title]));
    }
});

test('escapa los comodines % y _ en la búsqueda', function () {
    communitySearchTopic($this->author, ['title' => '100% aceite']);
    communitySearchTopic($this->author, ['title' => '100 grados']);
    communitySearchTopic($this->author, ['title' => 'a_b']);
    communitySearchTopic($this->author, ['title' => 'axb']);

    $this->actingAs($this->viewer);

    $this->get(route('community.search', ['q' => '100%']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('groups', fn ($groups) => communitySearchGroupItems($groups, 'topics')->pluck('title')->all() === ['100% aceite']));

    $this->get(route('community.search', ['q' => 'a_b']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('groups', fn ($groups) => communitySearchGroupItems($groups, 'topics')->pluck('title')->all() === ['a_b']));
});

test('agrupa por tipo, de lo más reciente a lo más antiguo y con 10 por grupo', function () {
    foreach (range(1, 12) as $index) {
        communitySearchTopic($this->author, ['title' => "Golf {$index}"], now()->subMinutes($index));
    }

    $this->actingAs($this->viewer);

    $this->get(route('community.search', ['q' => 'golf']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('groups', function ($groups) {
            return collect($groups)->pluck('type')->all() === ['topics']
                && communitySearchGroupItems($groups, 'topics')->pluck('title')->all()
                    === array_map(fn (int $index) => "Golf {$index}", range(1, 10))
                && communitySearchGroupItems($groups, 'topics')->pluck('url')->first()
                    === route('community.show', 'golf-1');
        }));
});

test('las respuestas enlazan a su tema sin repetir temas ya encontrados', function () {
    $both = communitySearchTopic($this->author, ['title' => 'Golf con respuestas'], now()->subMinutes(10));
    communitySearchReply($both, $this->author, 'Hablo de golf aquí.', now()->subMinutes(5));

    $onlyReply = communitySearchTopic($this->author, ['title' => 'Tema sin coincidencia', 'body' => 'Nada.'], now()->subMinutes(9));
    communitySearchReply($onlyReply, $this->author, 'Primera respuesta sobre golf.', now()->subMinutes(8));
    communitySearchReply($onlyReply, $this->author, 'Segunda respuesta sobre golf.', now()->subMinutes(4));

    $this->actingAs($this->viewer);

    $this->get(route('community.search', ['q' => 'golf']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('groups', function ($groups) use ($onlyReply) {
            $topics = communitySearchGroupItems($groups, 'topics');
            $replies = communitySearchGroupItems($groups, 'replies');

            return $topics->pluck('title')->all() === ['Golf con respuestas']
                && $replies->count() === 1
                && $replies->first()['title'] === 'Tema sin coincidencia'
                && $replies->first()['url'] === route('community.show', $onlyReply->slug)
                && str_contains($replies->first()['excerpt'], 'Segunda respuesta');
        }));
});

test('deja fuera lo oculto, las respuestas de temas ocultos y los perfiles ocultos salvo el propio', function () {
    communitySearchTopic($this->author, ['title' => 'Golf visible'], now()->subMinutes(20));
    communitySearchTopic($this->author, ['title' => 'Golf tema oculto'], now()->subMinutes(19))
        ->forceFill(['hidden_at' => now()])->save();

    $replyTopic = communitySearchTopic($this->author, ['title' => 'Tema base', 'body' => 'Nada.'], now()->subMinutes(18));
    communitySearchReply($replyTopic, $this->author, 'Golf respuesta oculta', now()->subMinutes(16))
        ->forceFill(['hidden_at' => now()])->save();
    communitySearchReply($replyTopic, $this->author, 'Golf respuesta buena', now()->subMinutes(17));

    $hiddenParent = communitySearchTopic($this->author, ['title' => 'Tema oculto padre', 'body' => 'Nada.'], now()->subMinutes(16));
    communitySearchReply($hiddenParent, $this->author, 'Golf dentro de tema oculto', now()->subMinutes(15));
    $hiddenParent->forceFill(['hidden_at' => now()])->save();

    communitySearchRoute($this->author, ['title' => 'Golf ruta visible']);
    communitySearchRoute($this->author, ['title' => 'Golf ruta oculta'])->forceFill(['hidden_at' => now()])->save();
    communitySearchMeetup($this->author, ['title' => 'Golf quedada visible']);
    communitySearchMeetup($this->author, ['title' => 'Golf quedada oculta'])->forceFill(['hidden_at' => now()])->save();
    communitySearchCar($this->author, ['brand' => 'Golf', 'model' => 'Visible']);
    communitySearchCar($this->author, ['brand' => 'Golf', 'model' => 'Oculto'])->forceFill(['hidden_at' => now()])->save();

    $hiddenAuthor = User::factory()->create(['name' => 'Oculto Perfil', 'profile_hidden' => true]);
    communitySearchTopic($hiddenAuthor, ['title' => 'Golf de perfil oculto'], now()->subMinutes(10));
    communitySearchRoute($hiddenAuthor, ['title' => 'Golf ruta de perfil oculto']);

    $this->actingAs($this->viewer);

    $this->get(route('community.search', ['q' => 'golf']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('groups', function ($groups) {
            $titles = collect($groups)
                ->flatMap(fn ($group) => collect($group['items'])->pluck('title'))
                ->all();

            return ! in_array('Golf tema oculto', $titles, true)
                && ! in_array('Golf ruta oculta', $titles, true)
                && ! in_array('Golf quedada oculta', $titles, true)
                && ! in_array('Golf Oculto', $titles, true)
                && ! in_array('Golf de perfil oculto', $titles, true)
                && ! in_array('Golf ruta de perfil oculto', $titles, true)
                && in_array('Golf visible', $titles, true)
                && in_array('Golf ruta visible', $titles, true)
                && in_array('Golf quedada visible', $titles, true)
                && in_array('Golf Visible', $titles, true)
                && communitySearchGroupItems($groups, 'replies')->count() === 1
                && str_contains(communitySearchGroupItems($groups, 'replies')->first()['excerpt'], 'respuesta buena');
        }));

    $this->actingAs($hiddenAuthor);

    $this->get(route('community.search', ['q' => 'golf']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('groups', function ($groups) {
            $titles = collect($groups)
                ->flatMap(fn ($group) => collect($group['items'])->pluck('title'))
                ->all();

            return in_array('Golf de perfil oculto', $titles, true)
                && in_array('Golf ruta de perfil oculto', $titles, true);
        }));
});

test('las quedadas pasadas o canceladas salen marcadas', function () {
    $future = communitySearchMeetup($this->author, ['title' => 'Golf futura']);
    $future->forceFill(['created_at' => now()->subMinutes(1)])->save();

    $past = communitySearchMeetup($this->author, ['title' => 'Golf pasada', 'starts_at' => now()->subDay()]);
    $past->forceFill(['created_at' => now()->subMinutes(2)])->save();

    $cancelled = communitySearchMeetup($this->author, ['title' => 'Golf cancelada', 'cancelled_at' => now()]);
    $cancelled->forceFill(['created_at' => now()->subMinutes(3)])->save();

    $this->actingAs($this->viewer);

    $this->get(route('community.search', ['q' => 'golf']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('groups', function ($groups) {
            $items = communitySearchGroupItems($groups, 'meetups')->keyBy('title');

            return $items->count() === 3
                && $items['Golf futura']['past'] === false
                && $items['Golf futura']['cancelled'] === false
                && $items['Golf pasada']['past'] === true
                && $items['Golf pasada']['cancelled'] === false
                && $items['Golf cancelada']['past'] === false
                && $items['Golf cancelada']['cancelled'] === true;
        }));
});

test('con menos de 2 letras pide más y sin resultados invita a abrir un tema', function () {
    $this->actingAs($this->viewer);

    $this->get(route('community.search', ['q' => 'a']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Community/Search')
            ->where('query', 'a')
            ->where('message', CommunitySearchService::SHORT_QUERY_MESSAGE)
            ->where('groups', []));

    $this->get(route('community.search', ['q' => 'golf']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('message', null)
            ->where('groups', []));

    $this->get(route('community.search', ['q' => str_repeat('a', CommunitySearchService::MAX_LENGTH + 1)]))
        ->assertSessionHasErrors('q');

    $vue = file_get_contents(resource_path('js/Pages/Community/Search.vue'));
    expect($vue)->toContain('Sin resultados')->toContain("route('community.create')");
});

test('nunca busca ni muestra matrícula, VIN, email ni datos privados del coche', function () {
    $owner = User::factory()->create(['name' => 'Ana Privada', 'email' => 'secreto@example.test']);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create([
        'brand' => 'Golf',
        'model' => 'Privado',
        'plate' => '9999ZZZ',
        'vin' => 'VINPRIVADO1234567',
        'commercial_name' => 'Style',
        'current_km' => 123456,
        'purchase_price' => 98765,
    ]);
    ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $owner->id, 'body' => 'Historia visible.']);

    $this->actingAs($this->viewer);

    foreach (['9999ZZZ', 'VINPRIVADO1234567', 'secreto@example.test', 'Historia visible'] as $private) {
        $this->get(route('community.search', ['q' => $private]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('groups', []));
    }

    $this->get(route('community.search', ['q' => 'golf']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('groups', function ($groups) {
            $car = communitySearchGroupItems($groups, 'cars')->first();
            $json = json_encode($groups);

            return $car !== null
                && $car['title'] === 'Golf Privado'
                && collect($car)->keys()->sort()->values()->all() === ['author', 'title', 'type', 'type_label', 'url', 'when']
                && ! str_contains($json, '9999ZZZ')
                && ! str_contains($json, 'VINPRIVADO1234567')
                && ! str_contains($json, 'secreto@example.test')
                && ! str_contains($json, 'Historia visible');
        }));
});

test('el buscador no hace una consulta por cada resultado', function () {
    $this->actingAs($this->viewer);

    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('community.search', ['q' => 'golf']))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $baselineSeed = communitySearchTopic($this->author, ['title' => 'Golf inicial']);
    communitySearchReply($baselineSeed, $this->author, 'Respuesta sobre golf.');
    communitySearchRoute($this->author, ['title' => 'Golf ruta inicial']);
    communitySearchMeetup($this->author, ['title' => 'Golf quedada inicial']);
    communitySearchCar($this->author, ['brand' => 'Golf', 'model' => 'Inicial']);

    $baseline = $queries();

    foreach (range(1, 5) as $index) {
        $topic = communitySearchTopic($this->author, ['title' => "Golf {$index}"]);
        communitySearchReply($topic, $this->author, 'Respuesta sobre golf.');
        communitySearchRoute($this->author, ['title' => "Golf ruta {$index}"]);
        communitySearchMeetup($this->author, ['title' => "Golf quedada {$index}"]);
        communitySearchCar($this->author, ['brand' => 'Golf', 'model' => "Coche {$index}"]);
    }

    expect($queries())->toBe($baseline);
});

test('busca en la comunidad sin tildes ni mayúsculas en los dos lados', function () {
    communitySearchTopic($this->author, ['title' => 'Cambio de batería', 'body' => 'Tutorial paso a paso.']);
    $replyTopic = communitySearchTopic($this->author, ['title' => 'Tema general', 'body' => 'Sin coincidencias.']);
    communitySearchReply($replyTopic, $this->author, 'Revisar la batería.');
    communitySearchRoute($this->author, ['title' => 'Ruta por la Peña', 'region' => 'Cádiz']);
    communitySearchMeetup($this->author, ['title' => 'Quedada de primavera', 'city' => 'Alcalá de Guadaíra']);
    communitySearchCar($this->author, ['brand' => 'Citroën', 'model' => 'Mégane']);

    $this->actingAs($this->viewer);

    $cases = [
        ['bateria', 'topics', 'Cambio de batería'],
        ['BATERÍA', 'topics', 'Cambio de batería'],
        ['bateria', 'replies', 'Tema general'],
        ['pena', 'routes', 'Ruta por la Peña'],
        ['cadiz', 'routes', 'Ruta por la Peña'],
        ['alcala', 'meetups', 'Quedada de primavera'],
        ['citroen', 'cars', 'Citroën Mégane'],
        ['MEGANE', 'cars', 'Citroën Mégane'],
    ];

    foreach ($cases as [$query, $type, $title]) {
        $this->get(route('community.search', ['q' => $query]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Community/Search')
                ->where('groups', fn ($groups) => communitySearchGroupItems($groups, $type)->pluck('title')->all() === [$title]));
    }
});
