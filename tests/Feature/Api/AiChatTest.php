<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\AiChatMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_requires_auth(): void
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'Hola',
        ]);

        $response->assertStatus(401);
    }

    public function test_chat_stores_messages_and_returns_reply(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'api.mistral.ai/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Respuesta de prueba']],
                ],
                'usage' => ['total_tokens' => 10],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/chat', [
            'message' => '¿Cuál es el IEDMT?',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('reply', 'Respuesta de prueba')
            ->assertJsonPath('session_id', fn ($v) => (bool) Str::isUuid($v));

        $this->assertDatabaseHas('ai_chat_messages', [
            'user_id' => $user->id,
            'role' => 'user',
            'content' => '¿Cuál es el IEDMT?',
        ]);

        $this->assertDatabaseHas('ai_chat_messages', [
            'user_id' => $user->id,
            'role' => 'assistant',
        ]);
    }
}