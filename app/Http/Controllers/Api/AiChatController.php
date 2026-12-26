<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiChatMessage;
use App\Services\MistralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiChatController extends Controller
{
    public function __construct(
        private MistralService $mistral
    ) {}

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'session_id' => ['nullable', 'string', 'max:36'],
        ]);

        $sessionId = $validated['session_id'] ?? (string) Str::uuid();
        $userId = $request->user()->id;

        $history = AiChatMessage::bySession($sessionId)
            ->recent(10)
            ->get()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->values()
            ->toArray();

        $systemPrompt = config('ai.system_prompt', <<<'PROMPT'
Eres el asistente de GarageOS. Ayudas con:
- Importación de vehículos Alemania → España (IEDMT, ITV, DGT)
- Mantenimiento del coche
- Suscripciones y planes
Responde en español, breve (max 4 párrafos), con bullets si listas pasos.
Si no sabes, di "consulta con un gestor". Nunca inventes cifras legales exactas.
PROMPT
        );

        $messages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $history,
            [['role' => 'user', 'content' => $validated['message']]]
        );

        $response = $this->mistral->chat($messages);

        $reply = $response['choices'][0]['message']['content'] ?? '';
        $tokensUsed = $response['usage']['total_tokens'] ?? 0;

        AiChatMessage::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'role' => 'user',
            'content' => $validated['message'],
        ]);

        AiChatMessage::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'role' => 'assistant',
            'content' => $reply,
            'tokens_used' => $tokensUsed,
        ]);

        return response()->json([
            'reply' => $reply,
            'session_id' => $sessionId,
        ]);
    }
}
