<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Community\Services\UserFollowNotifier;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->viewer = User::factory()->create(['name' => 'Vera Vista']);
    $this->author = User::factory()->create(['name' => 'Ana Autora']);
    $this->other = User::factory()->create(['name' => 'Beto Otro']);
});

test('seguir y dejar de seguir desde el perfil con el número de seguidores', function () {
    actingAs($this->viewer)->get(route('profile.show', $this->author))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Profile/Show')
            ->where('profile.mine', false)
            ->where('profile.following', false)
            ->where('profile.followers_count', 0));

    actingAs($this->viewer)->post(route('profile.follow', $this->author))->assertRedirect();
    expect(UserFollow::where('follower_id', $this->viewer->id)->where('followed_id', $this->author->id)->count())->toBe(1);

    actingAs($this->viewer)->post(route('profile.follow', $this->author));
    expect(UserFollow::where('follower_id', $this->viewer->id)->count())->toBe(1);

    actingAs($this->viewer)->get(route('profile.show', $this->author))
        ->assertInertia(fn ($page) => $page
            ->where('profile.following', true)
            ->where('profile.followers_count', 1));

    actingAs($this->other)->post(route('profile.follow', $this->author));
    actingAs($this->viewer)->get(route('profile.show', $this->author))
        ->assertInertia(fn ($page) => $page->where('profile.followers_count', 2));
    actingAs($this->viewer)->get(route('profile.show', $this->other))
        ->assertInertia(fn ($page) => $page
            ->where('profile.following', false)
            ->where('profile.followers_count', 0));

    actingAs($this->viewer)->delete(route('profile.unfollow', $this->author))->assertRedirect();
    expect(UserFollow::where('follower_id', $this->viewer->id)->where('followed_id', $this->author->id)->exists())->toBeFalse();
    actingAs($this->viewer)->get(route('profile.show', $this->author))
        ->assertInertia(fn ($page) => $page
            ->where('profile.following', false)
            ->where('profile.followers_count', 1));

    actingAs($this->viewer)->delete(route('profile.unfollow', $this->author))->assertRedirect();
    expect(UserFollow::where('follower_id', $this->viewer->id)->count())->toBe(0);
});

test('no puedes seguirte a ti mismo ni a un perfil oculto', function () {
    actingAs($this->viewer)->post(route('profile.follow', $this->viewer))->assertForbidden();
    actingAs($this->viewer)->delete(route('profile.unfollow', $this->viewer))->assertForbidden();

    $hidden = User::factory()->create(['profile_hidden' => true]);
    actingAs($this->viewer)->get(route('profile.show', $hidden))->assertNotFound();
    actingAs($this->viewer)->post(route('profile.follow', $hidden))->assertNotFound();
    actingAs($this->viewer)->delete(route('profile.unfollow', $hidden))->assertNotFound();
    actingAs($hidden)->post(route('profile.follow', $hidden))->assertForbidden();

    expect(UserFollow::count())->toBe(0);
});

test('seguir pide sesión y un usuario que no existe da 404', function () {
    $this->post(route('profile.follow', $this->author))->assertRedirect(route('login'));
    $this->delete(route('profile.unfollow', $this->author))->assertRedirect(route('login'));

    actingAs($this->viewer)->post(route('profile.follow', 999999))->assertNotFound();
    actingAs($this->viewer)->delete(route('profile.unfollow', 999999))->assertNotFound();
    expect(UserFollow::count())->toBe(0);
});

test('la actividad filtra la gente que sigo con el filtro en la URL y un estado vacío', function () {
    $followedTopic = ForumTopic::create([
        'user_id' => $this->author->id,
        'category' => 'general',
        'title' => 'Tema seguido',
        'body' => 'Contenido seguido.',
        'last_activity_at' => now()->subMinutes(10),
    ]);
    $followedTopic->forceFill(['created_at' => now()->subMinutes(10)])->save();

    $otherTopic = ForumTopic::create([
        'user_id' => $this->other->id,
        'category' => 'general',
        'title' => 'Tema ajeno',
        'body' => 'Contenido ajeno.',
        'last_activity_at' => now()->subMinutes(5),
    ]);
    $otherTopic->forceFill(['created_at' => now()->subMinutes(5)])->save();

    actingAs($this->viewer)->get(route('community.activity'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('tab', 'all')
            ->where('items', fn ($items) => $items->pluck('title')->all() === ['Tema ajeno', 'Tema seguido']));

    actingAs($this->viewer)->get(route('community.activity', ['tab' => 'following']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('tab', 'following')
            ->where('items', fn ($items) => $items->count() === 0)
            ->where('brandBlocks', fn ($blocks) => $blocks->isEmpty()));

    actingAs($this->viewer)->get(route('community.activity', ['tab' => 'raro']))
        ->assertSessionHasErrors('tab');

    actingAs($this->viewer)->post(route('profile.follow', $this->author));

    actingAs($this->viewer)->get(route('community.activity', ['tab' => 'following']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('tab', 'following')
            ->where('items', fn ($items) => $items->count() === 1
                && $items[0]['title'] === 'Tema seguido'
                && $items[0]['author'] === 'Ana'));
});

test('si a quien sigo oculta su perfil desaparece de gente que sigo', function () {
    actingAs($this->viewer)->post(route('profile.follow', $this->author));

    ForumTopic::create([
        'user_id' => $this->author->id,
        'category' => 'general',
        'title' => 'Tema que se esconderá',
        'body' => 'Contenido.',
        'last_activity_at' => now()->subMinute(),
    ]);

    actingAs($this->viewer)->get(route('community.activity', ['tab' => 'following']))
        ->assertInertia(fn ($page) => $page->where('items', fn ($items) => $items->count() === 1));

    $this->author->forceFill(['profile_hidden' => true])->save();

    actingAs($this->viewer)->get(route('community.activity', ['tab' => 'following']))
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => $items->count() === 0)
            ->where('brandBlocks', fn ($blocks) => $blocks->isEmpty()));

    expect(UserFollow::where('follower_id', $this->viewer->id)->exists())->toBeTrue();
});

test('cuando alguien a quien sigo publica una ruta o una quedada avisa solo a sus seguidores', function () {
    actingAs($this->viewer)->post(route('profile.follow', $this->author));

    actingAs($this->author)->post(route('trips.routes.store'), [
        'title' => 'Ruta de la sierra',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ])->assertSessionHasNoErrors();

    $routeNotification = Notification::where('user_id', $this->viewer->id)->sole();
    expect($routeNotification->type)->toBe('comunidad')
        ->and($routeNotification->channel)->toBe('in_app')
        ->and($routeNotification->title)->toBe('Ana ha publicado una ruta nueva')
        ->and($routeNotification->body)->toBe('Ruta de la sierra')
        ->and($routeNotification->data['url'])->toContain('/trips/routes/')
        ->and(Notification::where('user_id', $this->author->id)->count())->toBe(0)
        ->and(Notification::where('user_id', $this->other->id)->count())->toBe(0);

    actingAs($this->author)->post(route('trips.meetups.store'), [
        'title' => 'Quedada del sábado',
        'description' => 'Salimos a las nueve.',
        'place' => 'Plaza Mayor',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek()->format('Y-m-d H:i:s'),
    ])->assertSessionHasNoErrors();

    expect(Notification::where('user_id', $this->viewer->id)->count())->toBe(2);
    $meetupNotification = Notification::where('user_id', $this->viewer->id)->latest('id')->first();
    expect($meetupNotification->type)->toBe('comunidad')
        ->and($meetupNotification->title)->toBe('Ana ha publicado una quedada nueva')
        ->and($meetupNotification->body)->toBe('Quedada del sábado')
        ->and($meetupNotification->data['url'])->toContain('/trips/meetups/');
});

test('si el autor tiene el perfil oculto o el contenido está oculto no se avisa', function () {
    actingAs($this->viewer)->post(route('profile.follow', $this->author));
    $this->author->forceFill(['profile_hidden' => true])->save();

    actingAs($this->author)->post(route('trips.routes.store'), [
        'title' => 'Ruta con perfil oculto',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ])->assertSessionHasNoErrors();
    actingAs($this->author)->post(route('trips.meetups.store'), [
        'title' => 'Quedada con perfil oculto',
        'description' => 'Salimos a las nueve.',
        'place' => 'Plaza Mayor',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek()->format('Y-m-d H:i:s'),
    ])->assertSessionHasNoErrors();

    $this->author->forceFill(['profile_hidden' => false])->save();

    $hiddenRoute = TripRoute::create([
        'user_id' => $this->author->id,
        'title' => 'Ruta oculta',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    $hiddenRoute->forceFill(['hidden_at' => now()])->save();

    $hiddenMeetup = Meetup::create([
        'user_id' => $this->author->id,
        'title' => 'Quedada oculta',
        'description' => 'No debe avisar.',
        'place' => 'Plaza Mayor',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
    ]);
    $hiddenMeetup->forceFill(['hidden_at' => now()])->save();

    $cancelledMeetup = Meetup::create([
        'user_id' => $this->author->id,
        'title' => 'Quedada cancelada',
        'description' => 'No debe avisar.',
        'place' => 'Plaza Mayor',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
    ]);
    $cancelledMeetup->forceFill(['cancelled_at' => now()])->save();

    $notifier = app(UserFollowNotifier::class);
    $notifier->notifyRoute($hiddenRoute->refresh());
    $notifier->notifyMeetup($hiddenMeetup->refresh());
    $notifier->notifyMeetup($cancelledMeetup->refresh());

    expect(Notification::where('type', 'comunidad')->count())->toBe(0);
});
