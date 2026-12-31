<?php

use App\Models\User;
use App\Modules\Messaging\Models\Conversation;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->buyer = User::factory()->create();
    $this->seller = User::factory()->create();
    $this->conversation = Conversation::create([
        'buyer_id' => $this->buyer->id,
        'seller_id' => $this->seller->id,
        'subject' => 'Charla',
        'status' => 'active',
    ]);
});

test('F15: archivar una conversación solo la archiva para quien pulsa', function () {
    actingAs($this->buyer)->post(route('messaging.archive', $this->conversation))->assertRedirect();

    expect($this->conversation->fresh()->buyer_archived_at)->not->toBeNull()
        ->and($this->conversation->fresh()->seller_archived_at)->toBeNull();

    actingAs($this->buyer)->get(route('messaging.index'))
        ->assertInertia(fn ($page) => $page->has('conversations', 0));

    actingAs($this->seller)->get(route('messaging.index'))
        ->assertInertia(fn ($page) => $page->has('conversations', 1));

    actingAs($this->seller)->post(route('messaging.archive', $this->conversation))->assertRedirect();
    expect($this->conversation->fresh()->seller_archived_at)->not->toBeNull();

    actingAs($this->seller)->get(route('messaging.index'))
        ->assertInertia(fn ($page) => $page->has('conversations', 0));
});

test('F15: un tercero no puede archivar la conversación de otros', function () {
    $intruder = User::factory()->create();

    actingAs($intruder)->post(route('messaging.archive', $this->conversation))->assertForbidden();

    expect($this->conversation->fresh()->buyer_archived_at)->toBeNull()
        ->and($this->conversation->fresh()->seller_archived_at)->toBeNull();
});
