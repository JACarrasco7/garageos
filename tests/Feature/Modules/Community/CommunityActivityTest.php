<?php

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Identity\Models\Garage;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

function activityItemAt(Model $model, DateTimeInterface $when): Model
{
    $model->forceFill(['created_at' => $when])->save();

    return $model->refresh();
}

function activityTopic(User $author, array $attributes, DateTimeInterface $when): ForumTopic
{
    $topic = ForumTopic::create([
        'user_id' => $author->id,
        'category' => 'general',
        'body' => 'Contenido del tema.',
        'last_activity_at' => $when,
        ...$attributes,
    ]);

    return activityItemAt($topic, $when);
}

function activityMeetup(User $author, string $title, DateTimeInterface $createdAt, ?DateTimeInterface $startsAt = null): Meetup
{
    $meetup = Meetup::create([
        'user_id' => $author->id,
        'title' => $title,
        'description' => 'Quedada de prueba.',
        'place' => 'Plaza Mayor',
        'city' => 'Huelva',
        'starts_at' => $startsAt ?? now()->addWeek(),
    ]);

    return activityItemAt($meetup, $createdAt);
}

function activityCar(User $author, string $brand, string $model, DateTimeInterface $when): ClubCar
{
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($author))->create(['brand' => $brand, 'model' => $model]);
    $car = ClubCar::create(['vehicle_id' => $vehicle->id, 'user_id' => $author->id]);

    return activityItemAt($car, $when);
}

beforeEach(function () {
    $this->viewer = User::factory()->create(['name' => 'Vera Vista']);
    $this->author = User::factory()->create(['name' => 'Ana Autora']);
});

test('la actividad pide sesión y agrupa primero lo de la marca del usuario', function () {
    $this->get(route('community.activity'))->assertRedirect(route('login'));

    Vehicle::factory()->for(Garage::factory()->for($this->viewer))->create(['brand' => 'Seat', 'model' => 'León']);

    $seatTopic = activityTopic($this->author, ['title' => 'Tema de Seat', 'brand' => 'Seat', 'model' => 'León'], now()->subMinutes(10));
    $bmwTopic = activityTopic($this->author, ['title' => 'Tema de BMW', 'brand' => 'BMW', 'model' => 'Serie 3'], now()->subMinutes(9));
    $car = activityCar($this->author, 'Seat', 'Ibiza', now()->subMinutes(8));
    $route = TripRoute::create([
        'user_id' => $this->author->id,
        'title' => 'Ruta por la sierra',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    activityItemAt($route, now()->subMinutes(7));
    $startsAt = now()->addDays(3)->startOfMinute();
    $meetup = activityMeetup($this->author, 'Quedada del sábado', now()->subMinutes(6), $startsAt);
    $reply = $bmwTopic->replies()->create(['user_id' => $this->author->id, 'body' => 'Mira la bobina.']);
    activityItemAt($reply, now()->subMinutes(5));

    $this->actingAs($this->viewer);

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Community/Activity')
            ->where('tab', 'all')
            ->where('brandBlocks', fn ($blocks) => $blocks->count() === 1
                && $blocks[0]['brand'] === 'Seat'
                && collect($blocks[0]['items'])->pluck('title')->all() === ['Seat Ibiza', 'Tema de Seat']
                && collect($blocks[0]['items'])->pluck('type')->all() === ['car', 'topic'])
            ->where('brandBlocks.0.items.0.author', 'Ana')
            ->where('brandBlocks.0.items.0.type_label', 'Coche del club')
            ->where('brandBlocks.0.items.0.url', route('club.show', $car))
            ->where('brandBlocks.0.items.0.when', $car->created_at->toIso8601String())
            ->where('brandBlocks.0.items.1.url', route('community.show', $seatTopic->slug))
            ->where('items', fn ($items) => $items->pluck('title')->all() === ['Tema de BMW', 'Quedada del sábado', 'Ruta por la sierra']
                && $items->pluck('type')->all() === ['reply', 'meetup', 'route']
                && $items[0]['replies_count'] === 1)
            ->where('items.0.author', 'Ana')
            ->where('items.0.when', $reply->created_at->toIso8601String())
            ->where('items.1.when', $startsAt->toIso8601String())
            ->where('items.2.url', route('trips.routes.show', $route))
            ->where('items.1.url', route('trips.meetups.show', $meetup))
            ->where('items.0', fn ($item) => collect($item)->has('type_label')
                && collect($item)->has('author')
                && collect($item)->has('when')));
});

test('no salen temas, respuestas, rutas, quedadas ni coches ocultos o cancelados', function () {
    activityTopic($this->author, ['title' => 'Tema bueno'], now()->subMinutes(20));
    activityTopic($this->author, ['title' => 'Tema oculto'], now()->subMinutes(19))->forceFill(['hidden_at' => now()])->save();

    $hiddenParent = activityTopic($this->author, ['title' => 'Tema padre oculto'], now()->subMinutes(18))->forceFill(['hidden_at' => now()]);
    $hiddenParent->save();
    $replyInHidden = $hiddenParent->replies()->create(['user_id' => $this->author->id, 'body' => 'Respuesta en tema oculto.']);
    activityItemAt($replyInHidden, now()->subMinutes(17));

    $goodTopic = ForumTopic::where('title', 'Tema bueno')->sole();
    $goodReply = $goodTopic->replies()->create(['user_id' => $this->author->id, 'body' => 'Respuesta buena.']);
    activityItemAt($goodReply, now()->subMinutes(16));
    $hiddenReply = $goodTopic->replies()->create(['user_id' => $this->author->id, 'body' => 'Respuesta oculta.']);
    activityItemAt($hiddenReply, now()->subMinutes(15));
    $hiddenReply->forceFill(['hidden_at' => now()])->save();

    $goodRoute = TripRoute::create(['user_id' => $this->author->id, 'title' => 'Ruta buena', 'region' => 'Huelva', 'points' => [[37.89, -6.56], [37.87, -6.66]]]);
    activityItemAt($goodRoute, now()->subMinutes(14));
    $hiddenRoute = TripRoute::create(['user_id' => $this->author->id, 'title' => 'Ruta oculta', 'region' => 'Huelva', 'points' => [[37.89, -6.56], [37.87, -6.66]]]);
    activityItemAt($hiddenRoute, now()->subMinutes(13));
    $hiddenRoute->forceFill(['hidden_at' => now()])->save();

    activityMeetup($this->author, 'Quedada buena', now()->subMinutes(12));
    $cancelled = activityMeetup($this->author, 'Quedada cancelada', now()->subMinutes(11));
    $cancelled->forceFill(['cancelled_at' => now()])->save();
    $hiddenMeetup = activityMeetup($this->author, 'Quedada oculta', now()->subMinutes(10));
    $hiddenMeetup->forceFill(['hidden_at' => now()])->save();
    activityMeetup($this->author, 'Quedada pasada', now()->subMinutes(9), now()->subDay());

    activityCar($this->author, 'Seat', 'Bueno', now()->subMinutes(8));
    $hiddenCar = activityCar($this->author, 'Seat', 'Oculto', now()->subMinutes(7));
    $hiddenCar->forceFill(['hidden_at' => now()])->save();

    $this->actingAs($this->viewer);

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Community/Activity')
            ->where('brandBlocks', fn ($blocks) => $blocks->isEmpty())
            ->where('items', function ($items) {
                $titles = $items->pluck('title')->all();
                $types = $items->pluck('type')->all();

                expect($titles)->toContain('Tema bueno', 'Seat Bueno', 'Ruta buena', 'Quedada buena')
                    ->not->toContain('Tema oculto', 'Tema padre oculto', 'Ruta oculta', 'Quedada cancelada', 'Quedada oculta', 'Quedada pasada', 'Seat Oculto')
                    ->and(array_count_values($titles)['Tema bueno'])->toBe(1)
                    ->and($items->firstWhere('title', 'Tema bueno')['replies_count'])->toBe(1)
                    ->and($types)->toContain('reply')
                    ->and(count($titles))->toBe(4);

                return true;
            }));
});

test('los perfiles ocultos no salen para los demás pero sí para su dueño', function () {
    $hiddenAuthor = User::factory()->create(['name' => 'Oculta Perfil', 'profile_hidden' => true]);

    activityTopic($hiddenAuthor, ['title' => 'Tema de perfil oculto'], now()->subMinutes(5));
    $hiddenRoute = TripRoute::create(['user_id' => $hiddenAuthor->id, 'title' => 'Ruta de perfil oculto', 'region' => 'Huelva', 'points' => [[37.89, -6.56], [37.87, -6.66]]]);
    activityItemAt($hiddenRoute, now()->subMinutes(4));
    activityTopic($this->author, ['title' => 'Tema visible'], now()->subMinutes(3));

    $this->actingAs($this->viewer);

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => $items->pluck('title')->all() === ['Tema visible']));

    $this->actingAs($hiddenAuthor);

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => $items->pluck('title')->all() === ['Tema visible', 'Ruta de perfil oculto', 'Tema de perfil oculto']));
});

test('los elementos salen del más reciente al más antiguo y como mucho son 20', function () {
    activityTopic($this->author, ['title' => 'Tema antiguo'], now()->subHours(2));
    $route = TripRoute::create(['user_id' => $this->author->id, 'title' => 'Ruta intermedia', 'region' => 'Huelva', 'points' => [[37.89, -6.56], [37.87, -6.66]]]);
    activityItemAt($route, now()->subHour());
    $meetup = activityMeetup($this->author, 'Quedada intermedia', now()->subMinutes(90));
    $topic = ForumTopic::where('title', 'Tema antiguo')->sole();
    $reply = $topic->replies()->create(['user_id' => $this->author->id, 'body' => 'Respuesta reciente.']);
    activityItemAt($reply, now()->subMinutes(30));

    $this->actingAs($this->viewer);

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => $items->pluck('type')->all() === ['reply', 'route', 'meetup']
                && $items->pluck('title')->all() === ['Tema antiguo', 'Ruta intermedia', 'Quedada intermedia']));

    foreach (range(1, 25) as $index) {
        activityTopic($this->author, ['title' => "Tema nuevo {$index}"], now()->subMinutes(30 - $index));
    }

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => $items->count() === 20
                && $items[0]['title'] === 'Tema nuevo 25'
                && $items[19]['title'] === 'Tema nuevo 6'));
});

test('la actividad no hace una consulta por cada elemento', function () {
    $this->actingAs($this->viewer);
    $this->get(route('community.activity'))->assertOk();

    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('community.activity'))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $first = activityTopic($this->author, ['title' => 'Primero', 'brand' => 'Seat'], now()->subMinutes(5));
    $firstReply = $first->replies()->create(['user_id' => $this->author->id, 'body' => 'Respuesta.']);
    activityItemAt($firstReply, now()->subMinutes(5));
    $firstRoute = TripRoute::create(['user_id' => $this->author->id, 'title' => 'Ruta inicial', 'region' => 'Huelva', 'points' => [[37.89, -6.56], [37.87, -6.66]]]);
    activityItemAt($firstRoute, now()->subMinutes(5));
    activityMeetup($this->author, 'Quedada inicial', now()->subMinutes(5));
    activityCar($this->author, 'Seat', 'Inicial', now()->subMinutes(5));

    $baseline = $queries();

    foreach (range(1, 5) as $index) {
        $topic = activityTopic($this->author, ['title' => "Tema {$index}", 'brand' => 'Seat'], now()->subMinutes(10 + $index));
        $reply = $topic->replies()->create(['user_id' => $this->author->id, 'body' => 'Respuesta.']);
        activityItemAt($reply, now()->subMinutes(10 + $index));
        $route = TripRoute::create(['user_id' => $this->author->id, 'title' => "Ruta {$index}", 'region' => 'Huelva', 'points' => [[37.89, -6.56], [37.87, -6.66]]]);
        activityItemAt($route, now()->subMinutes(10 + $index));
        activityMeetup($this->author, "Quedada {$index}", now()->subMinutes(10 + $index));
        activityCar($this->author, 'Seat', "Coche {$index}", now()->subMinutes(10 + $index));
    }

    expect($queries())->toBe($baseline);
});

test('las respuestas de un mismo tema salen en una sola entrada con la última y su número', function () {
    $topic = activityTopic($this->author, ['title' => 'Tema con respuestas'], now()->subHour());
    $firstAuthor = User::factory()->create(['name' => 'Beto Uno']);
    $lastAuthor = User::factory()->create(['name' => 'Carla Última']);

    $first = $topic->replies()->create(['user_id' => $firstAuthor->id, 'body' => 'Primera.']);
    activityItemAt($first, now()->subMinutes(30));
    $second = $topic->replies()->create(['user_id' => $firstAuthor->id, 'body' => 'Segunda.']);
    activityItemAt($second, now()->subMinutes(20));
    $lastAt = now()->subMinutes(5)->startOfSecond();
    $last = $topic->replies()->create(['user_id' => $lastAuthor->id, 'body' => 'Tercera.']);
    activityItemAt($last, $lastAt);

    $this->actingAs($this->viewer);

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => $items->count() === 1
                && $items[0]['type'] === 'reply'
                && $items[0]['title'] === 'Tema con respuestas'
                && $items[0]['author'] === 'Carla'
                && $items[0]['replies_count'] === 3
                && $items[0]['when'] === $lastAt->toIso8601String()));
});

test('si el tema nuevo y sus respuestas entran a la vez sale una sola entrada', function () {
    $when = now()->subMinute()->startOfSecond();
    $topic = activityTopic($this->author, ['title' => 'Tema recién nacido'], $when);
    $reply = $topic->replies()->create(['user_id' => $this->author->id, 'body' => 'Respuesta inmediata.']);
    activityItemAt($reply, $when);

    $this->actingAs($this->viewer);

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => $items->count() === 1
                && $items[0]['title'] === 'Tema recién nacido'
                && $items[0]['type'] === 'reply'
                && $items[0]['replies_count'] === 1));
});

test('el límite de 20 se aplica después de agrupar respuestas del mismo tema', function () {
    $topic = activityTopic($this->author, ['title' => 'Tema agrupado'], now()->subHours(3));

    foreach (range(1, 15) as $index) {
        $reply = $topic->replies()->create(['user_id' => $this->author->id, 'body' => "Respuesta {$index}."]);
        activityItemAt($reply, now()->subMinutes(60 - $index));
    }

    foreach (range(1, 19) as $index) {
        activityTopic($this->author, ['title' => "Otro tema {$index}"], now()->subMinutes(100 + $index));
    }

    $this->actingAs($this->viewer);

    $this->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => $items->count() === 20
                && $items[0]['title'] === 'Tema agrupado'
                && $items[0]['replies_count'] === 15
                && $items->pluck('title')->contains('Otro tema 1')));
});
