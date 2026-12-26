<?php

namespace Tests\Feature\Api;

use App\Models\AiChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_requires_auth(): void
    {
        $response = $this->postJson('/assistant', [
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

        $response = $this->actingAs($user)->postJson('/assistant', [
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

    public function test_no_se_lee_la_conversacion_de_otro_y_va_en_orden(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        $session = (string) Str::uuid();

        foreach ([[$other, 'user', 'ajeno'], [$user, 'user', 'primero'], [$user, 'assistant', 'segundo']] as [$owner, $role, $content]) {
            AiChatMessage::create(['user_id' => $owner->id, 'session_id' => $session, 'role' => $role, 'content' => $content]);
        }

        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'ok']]]])]);
        $this->actingAs($user)->postJson('/assistant', ['message' => 'tercero', 'session_id' => $session])->assertOk();

        Http::assertSent(fn ($request) => array_column(array_slice($request['messages'], 1), 'content') === ['primero', 'segundo', 'tercero']);
    }

    public function test_si_el_proveedor_falla_responde_con_un_mensaje_claro(): void
    {
        Http::fake(['*' => Http::response('caido', 500)]);

        $this->actingAs(User::factory()->create())->postJson('/assistant', ['message' => 'Hola'])
            ->assertStatus(503)->assertJsonPath('message', 'El asistente no responde ahora mismo. Prueba en un rato.');
        $this->assertDatabaseCount('ai_chat_messages', 0);
    }
}
