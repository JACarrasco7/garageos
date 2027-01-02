<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Identity\Models\Garage;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Modules\Vehicle\Models\Vehicle;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

test('G20: desde el perfil se abre o reabre una conversación directa sin duplicarla', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create(['name' => 'Ana Otra']);

    actingAs($viewer)->get(route('profile.show', $other))
        ->assertInertia(fn ($page) => $page->where('profile.can_message', true));

    actingAs($viewer)->post(route('messaging.start', $other))->assertRedirect();
    $conversation = Conversation::sole();

    expect($conversation->buyer_id)->toBe($viewer->id)
        ->and($conversation->seller_id)->toBe($other->id)
        ->and($conversation->listing_id)->toBeNull();

    actingAs($viewer)->post(route('messaging.archive', $conversation));
    expect($conversation->fresh()->buyer_archived_at)->not->toBeNull();

    actingAs($other)->post(route('messaging.start', $viewer))
        ->assertRedirect(route('messaging.show', $conversation));

    expect(Conversation::count())->toBe(1)
        ->and($conversation->fresh()->buyer_archived_at)->toBeNull();
});

test('G20: no se puede escribir a un perfil oculto, a quien no recibe mensajes ni más de 10 nuevas al día', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create();

    actingAs($other)->patch(route('profile.messages'), ['policy' => 'inventada'])->assertSessionHasErrors('policy');
    actingAs($other)->patch(route('profile.messages'), ['policy' => 'nobody'])->assertSessionHasNoErrors();
    expect($other->fresh()->message_policy)->toBe('nobody');

    actingAs($viewer)->post(route('messaging.start', $other))->assertSessionHas('error', 'Esta persona no recibe mensajes.');
    expect(Conversation::count())->toBe(0);

    $hidden = User::factory()->create();
    $hidden->forceFill(['profile_hidden' => true])->save();
    actingAs($viewer)->post(route('messaging.start', $hidden))->assertNotFound();

    for ($i = 0; $i < 10; $i++) {
        Conversation::create([
            'buyer_id' => $viewer->id,
            'seller_id' => User::factory()->create()->id,
            'status' => 'active',
            'last_message_at' => now(),
        ]);
    }

    $eleventh = User::factory()->create();
    actingAs($viewer)->post(route('messaging.start', $eleventh))->assertSessionHas('error');
    expect(Conversation::where('seller_id', $eleventh->id)->exists())->toBeFalse();
});

test('G20: el menú recibe el número de conversaciones sin leer', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create();
    $conversation = Conversation::create([
        'buyer_id' => $viewer->id,
        'seller_id' => $other->id,
        'status' => 'active',
        'last_message_at' => now(),
    ]);
    Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $other->id,
        'content' => 'Hola',
        'is_read' => false,
    ]);

    actingAs($viewer)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('unreadMessages', 1));

    actingAs($other)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('unreadMessages', 0));
});

test('G20: una conversación denunciada llega a moderación con solo los últimos 20 mensajes', function () {
    $first = User::factory()->create(['name' => 'Ana Primera']);
    $second = User::factory()->create(['name' => 'Beto Segundo']);
    $conversation = Conversation::create([
        'buyer_id' => $first->id,
        'seller_id' => $second->id,
        'status' => 'active',
        'last_message_at' => now(),
    ]);

    for ($i = 1; $i <= 25; $i++) {
        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $i % 2 === 0 ? $second->id : $first->id,
            'content' => 'M'.$i,
        ]);
    }

    $stranger = User::factory()->create();
    actingAs($stranger)->post(route('messaging.report', $conversation), ['reason' => 'No soy parte'])->assertForbidden();

    actingAs($first)->post(route('messaging.report', $conversation), ['reason' => ''])
        ->assertSessionHasErrors('reason');
    actingAs($first)->post(route('messaging.report', $conversation), ['reason' => 'Me insulta'])
        ->assertSessionHas('success');
    actingAs($first)->post(route('messaging.report', $conversation), ['reason' => 'Otra vez']);

    expect(ContentReport::where('reportable_type', Conversation::class)->count())->toBe(1);

    $moderator = User::factory()->create()->assignRole(Role::findOrCreate('admin'));

    actingAs($first)->get(route('community.reports.index'))->assertForbidden();
    actingAs($moderator)->get(route('community.reports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('reports', 1)
            ->where('reports.0.type', 'conversation')
            ->where('reports.0.reason', 'Me insulta')
            ->has('reports.0.messages', 20)
            ->where('reports.0.messages.0.content', 'M6')
            ->where('reports.0.messages.19.content', 'M25'));

    actingAs($moderator)
        ->put(route('community.visibility', ['type' => 'conversation', 'id' => $conversation->id]), ['hidden' => false])
        ->assertSessionHas('success', 'Denuncia revisada.');

    expect(ContentReport::whereNull('resolved_at')->count())->toBe(0);

    expect(file_get_contents(resource_path('js/Pages/Messaging/Show.vue')))->toContain('últimos 20 mensajes')
        ->and(file_get_contents(resource_path('js/Pages/Legal/Privacy.vue')))->toContain('últimos 20 mensajes');
});

test('G20: los presupuestos desde un anuncio respetan el bloqueo y la política de mensajes', function () {
    $seller = User::factory()->create(['name' => 'Vende Coches']);
    $garage = Garage::factory()->create(['user_id' => $seller->id]);
    $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id]);
    $listing = MarketplaceListing::create([
        'user_id' => $seller->id,
        'vehicle_id' => $vehicle->id,
        'title' => 'Seat Ibiza',
        'description' => 'Buen estado',
        'price' => 3000,
        'location_city' => 'Huelva',
        'location_region' => 'Huelva',
        'status' => 'active',
        'expires_at' => now()->addMonth(),
    ]);

    $buyer = User::factory()->create();
    actingAs($buyer)->post(route('messaging.store'), ['listing_id' => $listing->id, 'message' => 'Hola'])
        ->assertSessionHasNoErrors();

    $conversation = Conversation::sole();
    expect(Notification::where('user_id', $seller->id)->where('type', 'mensaje')->count())->toBe(1);

    Notification::query()->delete();
    Message::query()->delete();
    $conversation->delete();

    $seller->forceFill(['message_policy' => 'nobody'])->save();
    actingAs($buyer)->post(route('messaging.store'), ['listing_id' => $listing->id, 'message' => 'Hola'])
        ->assertSessionHas('error');
    expect(Conversation::count())->toBe(0);

    $seller->forceFill(['message_policy' => 'all'])->save();
    actingAs($seller)->post(route('profile.block', $buyer))->assertSessionHas('success');
    actingAs($buyer)->post(route('messaging.store'), ['listing_id' => $listing->id, 'message' => 'Hola'])
        ->assertSessionHas('error');
    expect(Conversation::count())->toBe(0);
});
