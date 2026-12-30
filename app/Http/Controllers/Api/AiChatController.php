<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiChatMessage;
use App\Services\AiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class AiChatController extends Controller
{
    public function __construct(
        private AiChatService $assistant
    ) {}

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'session_id' => ['nullable', 'string', 'uuid'],
        ]);

        $sessionId = $validated['session_id'] ?? (string) Str::uuid();
        $userId = $request->user()->id;

        $history = AiChatMessage::where('user_id', $userId)
            ->bySession($sessionId)
            ->recent(10)
            ->get()
            ->reverse()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->values()
            ->toArray();

        $systemPrompt = config('ai.system_prompt');

        $messages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $history,
            [['role' => 'user', 'content' => $validated['message']]]
        );

        try {
            $result = $this->assistant->chat($messages);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'El asistente no responde ahora mismo. Prueba en un rato.'], 503);
        }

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
            'content' => $result['reply'],
            'tokens_used' => $result['tokens'],
        ]);

        return response()->json([
            'reply' => $result['reply'],
            'session_id' => $sessionId,
        ]);
    }
}
