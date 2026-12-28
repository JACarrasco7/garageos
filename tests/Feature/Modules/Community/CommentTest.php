<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Services\CommentNotifier;
use App\Modules\Identity\Models\Garage;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Ana Dueña', 'email' => 'ana@example.test']);
    $this->other = User::factory()->create(['name' => 'Beto Otro', 'email' => 'beto@example.test']);
    $this->third = User::factory()->create(['name' => 'Carla Tercera']);
    $this->moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));

    $this->route = TripRoute::create([
        'user_id' => $this->owner->id,
        'title' => 'Vuelta a la sierra',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    $this->meetup = Meetup::create([
        'user_id' => $this->owner->id,
        'title' => 'Desayuno y ruta',
        'description' => 'Salida a las 9.',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
    ]);
    $this->vehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $this->owner->id])->id,
        'brand' => 'Seat',
        'model' => 'León',
        'is_active' => true,
    ]);
    $this->car = ClubCar::create([
        'vehicle_id' => $this->vehicle->id,
        'user_id' => $this->owner->id,
        'body' => 'Mi León.',
    ]);
});

test('se comenta en una ruta, una quedada y un coche y se ve en su página', function () {
    actingAs($this->other);

    foreach ([['route', $this->route], ['meetup', $this->meetup], ['car', $this->car]] as [$type, $target]) {
        $this->post(route('community.comments.store', ['type' => $type, 'id' => $target->id]), ['body' => "Comentario en {$type}."])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Comentario publicado.');
    }

    expect(Comment::count())->toBe(3);

    $this->get(route('trips.routes.show', $this->route))->assertInertia(fn ($page) => $page
        ->has('comments.data', 1)
        ->where('comments.data.0.body', 'Comentario en route.')
        ->where('comments.data.0.author', 'Beto')
        ->where('comments.data.0.mine', true)
        ->where('comments.total', 1));
    $this->get(route('trips.meetups.show', $this->meetup))->assertInertia(fn ($page) => $page->has('comments.data', 1));
    $this->get(route('club.show', $this->car))->assertInertia(fn ($page) => $page->has('comments.data', 1));
});

test('las rutas se leen sin sesión y escribir pide cuenta', function () {
    $this->route->comments()->create(['user_id' => $this->other->id, 'body' => 'Comentario público.']);

    $this->get(route('trips.routes.show', $this->route))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('comments.data', 1)
            ->where('comments.data.0.author', 'Beto')
            ->where('comments.data.0.author_url', null)
            ->where('comments.data.0.mine', false)
            ->where('canModerate', false))
        ->assertDontSee($this->other->email);

    $this->post(route('community.comments.store', ['type' => 'route', 'id' => $this->route->id]), ['body' => 'Sin cuenta.'])
        ->assertRedirect(route('login'));

    expect(Comment::count())->toBe(1);

    $this->get(route('trips.meetups.show', $this->meetup))->assertRedirect(route('login'));
    $this->get(route('club.show', $this->car))->assertRedirect(route('login'));
});

test('valida vacío, corto y más de 2000 caracteres', function () {
    actingAs($this->other);
    $url = route('community.comments.store', ['type' => 'route', 'id' => $this->route->id]);

    $this->post($url, ['body' => ''])->assertSessionHasErrors(['body' => 'Escribe un comentario.']);
    $this->post($url, ['body' => 'x'])->assertSessionHasErrors('body');
    $this->post($url, ['body' => str_repeat('a', 2001)])
        ->assertSessionHasErrors(['body' => 'El comentario no puede tener más de 2000 caracteres.']);

    expect(Comment::count())->toBe(0);

    $this->post($url, ['body' => str_repeat('a', 2000)])->assertSessionHasNoErrors();

    expect(Comment::count())->toBe(1);
});

test('solo el autor o un moderador borran un comentario', function () {
    $comment = $this->route->comments()->create(['user_id' => $this->owner->id, 'body' => 'De Ana.']);

    actingAs($this->other);
    $this->delete(route('community.comments.destroy', $comment))->assertForbidden();
    expect(Comment::find($comment->id))->not->toBeNull();

    actingAs($this->moderator);
    $this->delete(route('community.comments.destroy', $comment))->assertSessionHas('success', 'Comentario borrado.');
    expect(Comment::find($comment->id))->toBeNull();

    $mine = $this->route->comments()->create(['user_id' => $this->other->id, 'body' => 'De Beto.']);
    actingAs($this->other);
    $this->delete(route('community.comments.destroy', $mine))->assertSessionHasNoErrors();
    expect(Comment::find($mine->id))->toBeNull();
});

test('los comentarios salen por fecha y paginados de 20 en 20', function () {
    for ($i = 1; $i <= 21; $i++) {
        $comment = $this->route->comments()->create(['user_id' => $this->other->id, 'body' => sprintf('Comentario %02d', $i)]);
        $comment->forceFill(['created_at' => now()->subMinutes(60 - $i)])->save();
    }

    actingAs($this->other);

    $this->get(route('trips.routes.show', $this->route))->assertInertia(fn ($page) => $page
        ->has('comments.data', 20)
        ->where('comments.data.0.body', 'Comentario 01')
        ->where('comments.data.19.body', 'Comentario 20')
        ->where('comments.total', 21)
        ->where('comments.prev_page_url', null)
        ->whereNot('comments.next_page_url', null));

    $this->get(route('trips.routes.show', ['route' => $this->route, 'page' => 2]))->assertInertia(fn ($page) => $page
        ->has('comments.data', 1)
        ->where('comments.data.0.body', 'Comentario 21')
        ->where('comments.prev_page_url', fn ($url) => $url !== null)
        ->where('comments.next_page_url', null));
});

test('no se comenta en contenido oculto ni en tipos o identificadores que no valen', function () {
    actingAs($this->other);

    $this->route->forceFill(['hidden_at' => now()])->save();
    $this->post(route('community.comments.store', ['type' => 'route', 'id' => $this->route->id]), ['body' => 'Oculto.'])->assertNotFound();

    $this->meetup->forceFill(['hidden_at' => now()])->save();
    $this->post(route('community.comments.store', ['type' => 'meetup', 'id' => $this->meetup->id]), ['body' => 'Oculto.'])->assertNotFound();

    $this->car->forceFill(['hidden_at' => now()])->save();
    $this->post(route('community.comments.store', ['type' => 'car', 'id' => $this->car->id]), ['body' => 'Oculto.'])->assertNotFound();

    $this->post(route('community.comments.store', ['type' => 'reply', 'id' => 1]), ['body' => 'Tipo raro.'])->assertNotFound();
    $this->post(route('community.comments.store', ['type' => 'route', 'id' => 99999]), ['body' => 'No existe.'])->assertNotFound();

    expect(Comment::count())->toBe(0)
        ->and(Notification::count())->toBe(0);
});

test('un comentario se denuncia y un moderador lo oculta igual que en el foro', function () {
    $comment = $this->route->comments()->create(['user_id' => $this->other->id, 'body' => 'Spam.']);

    actingAs($this->owner);
    $this->post(route('community.reports.store'), ['type' => 'comment', 'id' => $comment->id, 'reason' => 'Spam'])
        ->assertSessionHasNoErrors();
    $this->post(route('community.reports.store'), ['type' => 'comment', 'id' => $comment->id, 'reason' => 'Otra vez']);

    expect(ContentReport::where('reportable_type', Comment::class)->count())->toBe(1);

    actingAs($this->other);
    $this->get(route('community.reports.index'))->assertForbidden();
    $this->put(route('community.visibility', ['type' => 'comment', 'id' => $comment->id]), ['hidden' => true])->assertForbidden();

    actingAs($this->moderator);
    $this->get(route('community.reports.index'))->assertInertia(fn ($page) => $page
        ->has('reports', 1)
        ->where('reports.0.type', 'comment')
        ->where('reports.0.title', 'Comentario en la ruta Vuelta a la sierra')
        ->where('reports.0.body', 'Spam.')
        ->where('reports.0.author', 'Beto Otro')
        ->where('reports.0.url', route('trips.routes.show', $this->route)));

    $this->put(route('community.visibility', ['type' => 'comment', 'id' => $comment->id]), ['hidden' => true])
        ->assertSessionHas('success', 'Oculto para todos.');
    expect($comment->fresh()->hidden_at)->not->toBeNull()
        ->and(ContentReport::whereNull('resolved_at')->count())->toBe(0);

    actingAs($this->owner);
    $this->get(route('trips.routes.show', $this->route))->assertInertia(fn ($page) => $page
        ->has('comments.data', 0)
        ->where('comments.total', 0));
    $this->post(route('community.reports.store'), ['type' => 'comment', 'id' => $comment->id, 'reason' => 'Otra'])->assertNotFound();

    actingAs($this->moderator);
    $this->get(route('trips.routes.show', $this->route))->assertInertia(fn ($page) => $page
        ->has('comments.data', 1)
        ->where('comments.data.0.hidden', true));

    $this->put(route('community.visibility', ['type' => 'comment', 'id' => $comment->id]), ['hidden' => false]);
    actingAs($this->owner);
    $this->get(route('trips.routes.show', $this->route))->assertInertia(fn ($page) => $page->has('comments.data', 1));
});

test('comentar avisa al dueño de ruta, quedada o coche, nunca a uno mismo ni de contenido oculto', function () {
    actingAs($this->other);

    foreach ([['route', $this->route], ['meetup', $this->meetup], ['car', $this->car]] as [$type, $target]) {
        $this->post(route('community.comments.store', ['type' => $type, 'id' => $target->id]), ['body' => 'Hola.'])->assertSessionHasNoErrors();
    }

    $notifications = Notification::where('user_id', $this->owner->id)->where('type', 'comentario')->get();
    expect($notifications)->toHaveCount(3)
        ->and($notifications->pluck('title')->all())->toBe([
            'Beto ha comentado en tu ruta',
            'Beto ha comentado en tu quedada',
            'Beto ha comentado en tu coche',
        ])
        ->and($notifications->pluck('data')->pluck('url')->all())->toContain(
            route('trips.routes.show', $this->route, false),
            route('trips.meetups.show', $this->meetup, false),
            route('club.show', $this->car, false),
        )
        ->and(Notification::where('user_id', $this->other->id)->count())->toBe(0);

    actingAs($this->owner);
    $this->post(route('community.comments.store', ['type' => 'route', 'id' => $this->route->id]), ['body' => 'Mío.'])->assertSessionHasNoErrors();
    expect(Notification::count())->toBe(3);

    $this->route->forceFill(['hidden_at' => now()])->save();
    app(CommentNotifier::class)->notifyOwner($this->route->fresh(), $this->other);
    expect(Notification::count())->toBe(3);

    actingAs($this->other);
    $this->post(route('community.comments.store', ['type' => 'route', 'id' => $this->route->id]), ['body' => 'Oculto.'])->assertNotFound();
    expect(Notification::count())->toBe(3);
});

test('al borrar una ruta, una quedada o un coche no quedan comentarios ni denuncias', function () {
    $routeComment = $this->route->comments()->create(['user_id' => $this->other->id, 'body' => 'En la ruta.']);
    $meetupComment = $this->meetup->comments()->create(['user_id' => $this->other->id, 'body' => 'En la quedada.']);
    $carComment = $this->car->comments()->create(['user_id' => $this->other->id, 'body' => 'En el coche.']);

    foreach ([$routeComment, $meetupComment, $carComment] as $comment) {
        $comment->reports()->create(['user_id' => $this->owner->id, 'reason' => 'Denuncia']);
    }

    actingAs($this->owner);
    $this->delete(route('trips.routes.destroy', $this->route))->assertSessionHasNoErrors();
    $this->delete(route('club.destroy', $this->vehicle))->assertSessionHasNoErrors();
    $this->meetup->delete();

    expect(Comment::count())->toBe(0)
        ->and(ContentReport::count())->toBe(0);
});

test('al borrar la cuenta no quedan comentarios ni denuncias con datos personales', function () {
    $otherRoute = TripRoute::create([
        'user_id' => $this->other->id,
        'title' => 'Ruta de Beto',
        'region' => 'Cádiz',
        'points' => [[36.53, -6.29], [36.52, -6.28]],
    ]);

    $ownersComment = $otherRoute->comments()->create(['user_id' => $this->owner->id, 'body' => 'Dato personal de Ana.']);
    $ownersComment->reports()->create(['user_id' => $this->other->id, 'reason' => 'Denuncia sobre Ana']);

    $this->route->comments()->create(['user_id' => $this->other->id, 'body' => 'Comentario en ruta de Ana.']);
    $this->meetup->comments()->create(['user_id' => $this->other->id, 'body' => 'Comentario en quedada de Ana.']);
    $this->car->comments()->create(['user_id' => $this->other->id, 'body' => 'Comentario en coche de Ana.']);

    $kept = $otherRoute->comments()->create(['user_id' => $this->third->id, 'body' => 'Esto se queda.']);

    actingAs($this->owner)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($this->owner->id))->toBeNull()
        ->and(Comment::count())->toBe(1)
        ->and(Comment::find($kept->id))->not->toBeNull()
        ->and(ContentReport::count())->toBe(0);
});
