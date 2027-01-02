<?php

use App\Models\User;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

test('G20: moderación suspende y levanta la suspensión con motivo, registro y buscador de usuarios', function () {
    $events = [];
    $channel = Mockery::mock();
    $channel->shouldReceive('info')->andReturnUsing(function (string $message) use (&$events) {
        $events[] = $message;
    });
    Log::shouldReceive('channel')->with('seguridad')->andReturn($channel);

    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    $superadmin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));
    $target = User::factory()->create(['name' => 'Ana Suspendida']);
    $regular = User::factory()->create();

    actingAs($regular)->post(route('community.moderation.suspend', $target), [
        'duration' => '7', 'reason' => 'Motivo de prueba',
    ])->assertForbidden();
    actingAs($regular)->getJson(route('community.moderation.users'))->assertForbidden();

    actingAs($admin)->post(route('community.moderation.suspend', $target), [
        'duration' => '3', 'reason' => '',
    ])->assertSessionHasErrors(['duration', 'reason']);

    actingAs($admin)->post(route('community.moderation.suspend', $target), [
        'duration' => '7',
        'reason' => 'Insultos repetidos',
    ])->assertSessionHas('success');

    $target->refresh();
    expect($target->isSuspended())->toBeTrue()
        ->and($target->suspension_reason)->toBe('Insultos repetidos')
        ->and($target->suspended_by)->toBe($admin->id)
        ->and($target->suspended_until)->not->toBeNull()
        ->and($events)->toContain(SecurityLog::USER_SUSPENDED);

    actingAs($admin)->post(route('community.moderation.suspend', $superadmin), [
        'duration' => '30', 'reason' => 'No se debe poder',
    ])->assertSessionHas('error');
    expect($superadmin->fresh()->isSuspended())->toBeFalse();

    actingAs($admin)->post(route('community.moderation.suspend', $admin), [
        'duration' => '7', 'reason' => 'A sí mismo',
    ])->assertSessionHas('error');
    expect($admin->fresh()->isSuspended())->toBeFalse();

    actingAs($admin)->getJson(route('community.moderation.users', ['q' => 'suspendida']))
        ->assertOk()
        ->assertJsonPath('users.0.id', $target->id)
        ->assertJsonPath('users.0.suspended', true)
        ->assertJsonPath('users.0.can_suspend', true);

    actingAs($admin)->delete(route('community.moderation.lift', $target))->assertSessionHas('success');
    expect($target->fresh()->isSuspended())->toBeFalse()
        ->and($events)->toContain(SecurityLog::USER_UNSUSPENDED);

    $target->forceFill([
        'suspended_at' => now()->subMonth(),
        'suspended_until' => now()->subDay(),
        'suspension_reason' => 'Caducada',
    ])->save();
    expect($target->fresh()->isSuspended())->toBeFalse();
});

test('G20: quien está suspendido entra y ve el motivo, pero no publica, comenta, escribe ni pide presupuestos', function () {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    $target = User::factory()->create();
    $other = User::factory()->create();

    $otherTopic = ForumTopic::create([
        'user_id' => $other->id,
        'category' => 'general',
        'title' => 'Tema ajeno',
        'body' => 'Contenido ajeno.',
        'last_activity_at' => now(),
    ]);
    $otherRoute = TripRoute::create([
        'user_id' => $other->id,
        'title' => 'Ruta ajena',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ]);

    actingAs($admin)->post(route('community.moderation.suspend', $target), [
        'duration' => '30',
        'reason' => 'Spam en el foro',
    ])->assertSessionHas('success');

    $target->refresh();

    actingAs($target)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('suspension.reason', 'Spam en el foro')
            ->whereNotNull('suspension.until'));

    actingAs($target)->post(route('community.store'), [
        'category' => 'general',
        'title' => 'Tema prohibido',
        'body' => 'No debería publicarse nunca.',
    ])->assertSessionHas('error');

    actingAs($target)
        ->post(route('community.comments.store', ['type' => 'route', 'id' => $otherRoute->id]), ['body' => 'Comentario'])
        ->assertSessionHas('error');
    actingAs($target)
        ->post(route('community.replies.store', $otherTopic), ['body' => 'Respuesta'])
        ->assertSessionHas('error');
    actingAs($target)->post(route('messaging.start', $other))->assertSessionHas('error');

    $workshop = Workshop::create([
        'user_id' => $other->id,
        'name' => 'Talleres Pepe',
        'city' => 'Huelva',
        'is_verified' => true,
    ]);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($target))->create();
    actingAs($target)->post(route('quotes.store'), [
        'workshop_id' => $workshop->id,
        'vehicle_id' => $vehicle->id,
        'work_type' => 'frenos',
        'message' => 'Hace ruido al frenar y quiero que lo miren.',
    ])->assertSessionHas('error');

    actingAs($target)->post(route('trips.routes.store'), [
        'title' => 'Ruta prohibida',
        'region' => 'Huelva',
        'points' => [[37.89, -6.56], [37.87, -6.66]],
    ])->assertSessionHas('error');
    actingAs($target)->post(route('trips.meetups.store'), [
        'title' => 'Quedada prohibida',
        'description' => 'No debería publicarse.',
        'place' => 'Plaza',
        'city' => 'Huelva',
        'starts_at' => now()->addWeek()->format('Y-m-d H:i'),
    ])->assertSessionHas('error');

    expect(ForumTopic::where('user_id', $target->id)->count())->toBe(0)
        ->and(ForumReply::count())->toBe(0)
        ->and(Comment::count())->toBe(0)
        ->and(Conversation::count())->toBe(0)
        ->and(WorkshopQuote::count())->toBe(0)
        ->and(TripRoute::where('user_id', $target->id)->count())->toBe(0)
        ->and(Meetup::count())->toBe(0);
});

test('G20: una cuenta suspendida puede exportar sus datos y borrar su cuenta', function () {
    Storage::fake('local');
    Storage::fake('public');

    $target = User::factory()->create();
    $target->forceFill([
        'suspended_at' => now(),
        'suspended_until' => null,
        'suspension_reason' => 'Suspensión indefinida',
    ])->save();

    actingAs($target)->get(route('dashboard'))->assertOk();
    actingAs($target)->get(route('data-export.export'))->assertOk();

    actingAs($target)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($target->id))->toBeNull();
});
