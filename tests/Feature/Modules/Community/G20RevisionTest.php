<?php

use App\Http\Middleware\EnsureUserNotSuspended;
use App\Models\User;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

/**
 * En PostgreSQL una sentencia que choca con el índice único deja abortada la transacción
 * de la prueba; se cierra y se reabre con el mismo nivel para poder seguir comprobando.
 */
function cierraTransaccionAbortada(): void
{
    $connection = DB::connection();
    $pdo = $connection->getPdo();

    if ($connection->getDriverName() !== 'pgsql' || ! $pdo->inTransaction()) {
        return;
    }

    $level = $connection->transactionLevel();
    $pdo->exec('ROLLBACK');

    if ($level === 0) {
        return;
    }

    $pdo->exec('BEGIN');
    for ($i = 1; $i <= $level; $i++) {
        $pdo->exec('SAVEPOINT trans'.$i);
    }

    (new ReflectionProperty($connection, 'transactions'))->setValue($connection, $level);
}

test('G20 revisión: las rutas de escribir de comunidad, viajes, mensajes, mercado y talleres bloquean la suspensión o están en excepciones', function () {
    $modules = ['Community', 'Trips', 'Messaging', 'Marketplace', 'Maintenance', 'Providers'];

    $exceptions = [
        // Moderación y administración.
        'admin.claims.approve',
        'admin.claims.reject',
        'community.moderation.suspend',
        'community.visibility',
        'community.lock',
        'workshops.verify',

        // Estado propio de la cuenta y protección frente a otros.
        'profile.block',
        'messaging.read',
        'messaging.archive',
        'messaging.block',
        'marketplace.analyze.store',
        'marketplace.favorite',
        'marketplace.payment',

        // Datos propios del coche.
        'maintenance.store',
        'maintenance.update',
        'maintenance.bulk.store',
        'maintenance-plan.store',
        'maintenance-plan.propose',
        'maintenance-plan.update',
        'maintenance-plan.confirm',
        'itv.store',
        'itv.settings',
        'issues.store',
        'issues.close',
        'issues.reopen',
    ];

    $routes = collect(Route::getRoutes()->getRoutes())->filter(function ($route) use ($modules) {
        $action = (string) $route->getActionName();

        $fromModules = collect($modules)->contains(
            fn (string $module) => str_contains($action, "App\\Modules\\{$module}\\")
        );

        return $fromModules && collect($route->methods())->intersect(['POST', 'PUT', 'PATCH'])->isNotEmpty();
    });

    expect($routes)->not->toBeEmpty();

    $missing = $routes
        ->reject(fn ($route) => in_array($route->getName(), $exceptions, true))
        ->reject(function ($route) {
            $middleware = $route->gatherMiddleware();

            return in_array('not.suspended', $middleware, true)
                || in_array(EnsureUserNotSuspended::class, $middleware, true);
        })
        ->map(fn ($route) => $route->methods()[0].' '.$route->uri().' ('.$route->getName().')')
        ->values()
        ->all();

    expect($missing)->toBe([]);
});

test('G20 revisión: una cuenta suspendida no escribe a otros pero conserva lo propio y sus coches', function () {
    Storage::fake('local');
    Storage::fake('public');

    $suspended = User::factory()->create();
    $suspended->forceFill([
        'suspended_at' => now(),
        'suspended_until' => now()->addWeek(),
        'suspension_reason' => 'Prueba de moderación',
    ])->save();
    $other = User::factory()->create();

    actingAs($suspended)->post(route('profile.follow', $other))
        ->assertSessionHas('error', User::SUSPENDED_ACTION_ERROR);
    expect(UserFollow::count())->toBe(0);

    $topic = ForumTopic::create([
        'user_id' => $other->id,
        'category' => 'general',
        'title' => 'Tema ajeno',
        'body' => 'Contenido ajeno.',
        'slug' => 'tema-ajeno',
        'last_activity_at' => now(),
    ]);

    actingAs($suspended)->post(route('community.reports.store'), [
        'type' => 'topic', 'id' => $topic->id, 'reason' => 'No procede',
    ])->assertSessionHas('error', User::SUSPENDED_ACTION_ERROR);
    expect(ContentReport::count())->toBe(0);

    $conversation = Conversation::create([
        'buyer_id' => $suspended->id,
        'seller_id' => $other->id,
        'status' => 'active',
        'last_message_at' => now(),
    ]);

    actingAs($suspended)->post(route('messaging.reply', $conversation), ['message' => 'Hola'])
        ->assertSessionHas('error', User::SUSPENDED_ACTION_ERROR);
    expect(Message::count())->toBe(0);

    actingAs($suspended)->post(route('messaging.report', $conversation), ['reason' => 'Me insulta'])
        ->assertSessionHas('error', User::SUSPENDED_ACTION_ERROR);
    expect(ContentReport::count())->toBe(0);

    // Marcar como leído es estado propio: sigue permitido.
    actingAs($suspended)->postJson(route('messaging.read', $conversation))->assertOk();

    $vehicle = Vehicle::factory()->for(Garage::factory()->for($suspended))->create(['current_km' => 50000]);
    $entry = MaintenanceEntry::create([
        'vehicle_id' => $vehicle->id,
        'type' => 'aceite',
        'title' => 'Aceite',
        'km_at_service' => 40000,
        'service_date' => '2026-01-10',
    ]);

    actingAs($suspended)->put(route('maintenance.update', $entry), [
        'type' => 'aceite',
        'title' => 'Aceite cambiado',
        'km_at_service' => 60000,
        'service_date' => '2026-01-10',
    ])->assertSessionHasNoErrors();

    expect($entry->fresh()->title)->toBe('Aceite cambiado');
});

test('G20 revisión: un moderador no superadmin no puede suspender a un administrador ni a otro moderador', function () {
    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    $otherModerator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));
    $superadmin = User::factory()->create()->assignRole(Role::findOrCreate('superadmin'));

    actingAs($moderator)->post(route('community.moderation.suspend', $otherModerator), [
        'duration' => '7',
        'reason' => 'No debería poder',
    ])->assertSessionHas('error');

    expect($otherModerator->fresh()->isSuspended())->toBeFalse();

    actingAs($moderator)->getJson(route('community.moderation.users', ['q' => $otherModerator->email]))
        ->assertOk()
        ->assertJsonPath('users.0.id', $otherModerator->id)
        ->assertJsonPath('users.0.can_suspend', false);

    actingAs($superadmin)->getJson(route('community.moderation.users', ['q' => $otherModerator->email]))
        ->assertOk()
        ->assertJsonPath('users.0.can_suspend', true);

    actingAs($superadmin)->post(route('community.moderation.suspend', $otherModerator), [
        'duration' => '7',
        'reason' => 'Abuso de permisos',
    ])->assertSessionHas('success');

    expect($otherModerator->fresh()->isSuspended())->toBeTrue();

    actingAs($superadmin)->post(route('community.moderation.suspend', $superadmin), [
        'duration' => '7',
        'reason' => 'Nunca',
    ])->assertSessionHas('error');

    expect($superadmin->fresh()->isSuspended())->toBeFalse();
});

test('G20 revisión: la migración fusiona conversaciones directas duplicadas antes de crear el índice único', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $migration = require database_path('migrations/2027_01_02_000001_create_blocks_and_user_controls.php');

    DB::statement('DROP INDEX IF EXISTS conversations_direct_unique');

    $original = Conversation::create([
        'buyer_id' => $first->id,
        'seller_id' => $second->id,
        'status' => 'active',
        'last_message_at' => now(),
    ]);

    $duplicate = Conversation::create([
        'buyer_id' => $second->id,
        'seller_id' => $first->id,
        'status' => 'active',
        'last_message_at' => now(),
    ]);

    Message::create([
        'conversation_id' => $original->id,
        'sender_id' => $first->id,
        'content' => 'Primero',
    ]);
    Message::create([
        'conversation_id' => $duplicate->id,
        'sender_id' => $second->id,
        'content' => 'Segundo',
    ]);

    $migration->deduplicateDirectConversations();
    $migration->createDirectConversationIndex();

    expect(Conversation::whereNull('listing_id')->count())->toBe(1)
        ->and(Conversation::find($duplicate->id))->toBeNull()
        ->and(Message::where('conversation_id', $original->id)->count())->toBe(2);

    expect(fn () => Conversation::create([
        'buyer_id' => $second->id,
        'seller_id' => $first->id,
        'status' => 'active',
        'last_message_at' => now(),
    ]))->toThrow(QueryException::class);

    cierraTransaccionAbortada();
});
