<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\UserBlock;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Identity\Models\Garage;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

test('G20: bloquear impide escribir, comentar, seguir, apuntarse y verse en actividad y buscador', function () {
    $viewer = User::factory()->create(['name' => 'Vera Vista']);
    $other = User::factory()->create(['name' => 'Beto Bloqueado']);

    UserFollow::create(['follower_id' => $viewer->id, 'followed_id' => $other->id]);
    UserFollow::create(['follower_id' => $other->id, 'followed_id' => $viewer->id]);

    $conversation = Conversation::create([
        'buyer_id' => $viewer->id,
        'seller_id' => $other->id,
        'status' => 'active',
        'last_message_at' => now(),
    ]);

    $viewerRoute = TripRoute::create([
        'user_id' => $viewer->id,
        'title' => 'Ruta de Vera',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);
    $otherTopic = ForumTopic::create([
        'user_id' => $other->id,
        'category' => 'general',
        'title' => 'Tema bloqueado visible',
        'body' => 'Contenido del tema bloqueado.',
        'last_activity_at' => now(),
    ]);
    $viewerTopic = ForumTopic::create([
        'user_id' => $viewer->id,
        'category' => 'general',
        'title' => 'Tema de Vera',
        'body' => 'Contenido de Vera.',
        'last_activity_at' => now(),
    ]);
    $meetup = Meetup::create([
        'user_id' => $viewer->id,
        'title' => 'Quedada de Vera',
        'description' => 'Salida de prueba',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek(),
        'max_attendees' => 5,
    ]);
    $meetup->attendees()->attach($viewer->id);

    actingAs($viewer)->post(route('profile.block', $other))->assertSessionHas('success');

    expect(UserBlock::where('blocker_id', $viewer->id)->where('blocked_id', $other->id)->exists())->toBeTrue()
        ->and(UserFollow::where('follower_id', $viewer->id)->orWhere('followed_id', $viewer->id)->count())->toBe(0)
        ->and($conversation->fresh()->status)->toBe('blocked')
        ->and(Notification::where('user_id', $other->id)->count())->toBe(0);

    actingAs($other)->get(route('profile.show', $viewer))->assertNotFound();
    actingAs($viewer)->get(route('profile.show', $other))->assertNotFound();
    actingAs($other)->post(route('profile.follow', $viewer))->assertNotFound();
    actingAs($other)->post(route('messaging.reply', $conversation), ['message' => 'Hola'])->assertForbidden();

    actingAs($other)
        ->post(route('community.comments.store', ['type' => 'route', 'id' => $viewerRoute->id]), ['body' => 'Comentario'])
        ->assertSessionHas('error');
    actingAs($other)
        ->post(route('community.replies.store', $viewerTopic), ['body' => 'Respuesta'])
        ->assertSessionHas('error');
    actingAs($other)->post(route('trips.meetups.attend', $meetup))->assertSessionHas('error');

    expect(Comment::count())->toBe(0)
        ->and(ForumReply::count())->toBe(0)
        ->and($meetup->attendees()->count())->toBe(1)
        ->and($meetup->waitlist()->count())->toBe(0);

    actingAs($viewer)->get(route('community.activity'))
        ->assertInertia(fn ($page) => $page
            ->where('items', fn ($items) => ! collect($items)->pluck('title')->contains('Tema bloqueado visible')));

    actingAs($viewer)->get(route('community.search', ['q' => 'bloqueado']))
        ->assertInertia(fn ($page) => $page
            ->where('groups', fn ($groups) => collect($groups)
                ->flatMap(fn ($group) => collect($group['items'])->pluck('title'))
                ->doesntContain('Tema bloqueado visible')));

    expect($otherTopic->title)->toBe('Tema bloqueado visible');
});

test('G20: la conversación nunca vuelve a activa mientras quede un bloqueo', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $conversation = Conversation::create([
        'buyer_id' => $first->id,
        'seller_id' => $second->id,
        'status' => 'active',
        'last_message_at' => now(),
    ]);

    actingAs($first)->post(route('messaging.block', $conversation))->assertRedirect(route('messaging.index'));
    expect($conversation->fresh()->status)->toBe('blocked');

    actingAs($second)->post(route('profile.block', $first));

    actingAs($first)->delete(route('profile.unblock', $second));
    expect($conversation->fresh()->status)->toBe('blocked');

    actingAs($second)->delete(route('profile.unblock', $first));
    expect($conversation->fresh()->status)->toBe('active');

    actingAs($first)->post(route('profile.block', $first))->assertForbidden();
});

test('G20: el perfil lista a las personas bloqueadas y permite desbloquearlas', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create(['name' => 'Ana Bloqueada']);

    actingAs($viewer)->post(route('profile.block', $other));

    actingAs($viewer)->get(route('profile.edit'))
        ->assertInertia(fn ($page) => $page
            ->where('messagePolicy', 'all')
            ->has('blockedUsers', 1)
            ->where('blockedUsers.0.id', $other->id)
            ->where('blockedUsers.0.name', 'Ana'));

    actingAs($viewer)->delete(route('profile.unblock', $other))->assertSessionHas('success');
    expect(UserBlock::count())->toBe(0);
});

test('G20: las denuncias de contenido borrado no tapan las que sí existen', function () {
    $reporter = User::factory()->create();
    $author = User::factory()->create();
    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));

    for ($i = 0; $i < 105; $i++) {
        DB::table('content_reports')->insert([
            'user_id' => $reporter->id,
            'reportable_type' => ForumTopic::class,
            'reportable_id' => 900000 + $i,
            'reason' => 'Contenido ya borrado',
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);
    }

    $topic = ForumTopic::create([
        'user_id' => $author->id,
        'category' => 'general',
        'title' => 'Tema real denunciado',
        'body' => 'Contenido que sigue existiendo.',
        'last_activity_at' => now(),
    ]);

    actingAs($reporter)->post(route('community.reports.store'), [
        'type' => 'topic',
        'id' => $topic->id,
        'reason' => 'Spam real',
    ])->assertSessionHasNoErrors();

    actingAs($moderator)->get(route('community.reports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('reports', 1)
            ->where('reports.0.title', 'Tema real denunciado')
            ->where('reports.0.reason', 'Spam real'));

    expect(ContentReport::whereNull('resolved_at')->count())->toBe(106);
});

test('G20: bloquear también impide comentar en el coche del club de la otra persona', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'garage_id' => Garage::factory()->create(['user_id' => $other->id])->id,
    ]);
    $car = ClubCar::create(['user_id' => $other->id, 'vehicle_id' => $vehicle->id, 'body' => 'Mi coche']);

    actingAs($viewer)->post(route('profile.block', $other));

    actingAs($viewer)
        ->post(route('community.comments.store', ['type' => 'car', 'id' => $car->id]), ['body' => 'Qué bonito'])
        ->assertSessionHas('error');

    expect(Comment::count())->toBe(0);
});
