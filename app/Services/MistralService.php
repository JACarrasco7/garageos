<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MistralService
{
    public function chat(array $messages, ?int $maxTokens = null, ?float $temperature = null): array
    {
        $response = Http::withToken(config('services.mistral.api_key'))
            ->timeout(30)
            ->post(config('services.mistral.base_url') . '/chat/completions', [
                'model' => config('services.mistral.model'),
                'messages' => $messages,
                'temperature' => $temperature ?? config('services.mistral.temperature'),
                'max_tokens' => $maxTokens ?? config('services.mistral.max_tokens'),
            ]);

        return $response->throw()->json();
    }

    public function stream(string $sessionId, string $message, int $userId): \Generator
    {
        $history = \App\Models\AiChatMessage::bySession($sessionId)
            ->recent(10)
            ->get()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->values()
            ->toArray();

        $history[] = ['role' => 'user', 'content' => $message];

        $response = Http::withToken(config('services.mistral.api_key'))
            ->timeout(60)
            ->withOptions(['stream' => true])
            ->post(config('services.mistral.base_url') . '/chat/completions', [
                'model' => config('services.mistral.model'),
                'messages' => $history,
                'temperature' => config('services.mistral.temperature'),
                'max_tokens' => config('services.mistral.max_tokens'),
                'stream' => true,
            ]);

        $fullContent = '';
        $response->throw()->each(function ($chunk) use (&$fullContent) {
            $data = json_decode($chunk, true);
            if (isset($data['choices'][0]['delta']['content'])) {
                $delta = $data['choices'][0]['delta']['content'];
                $fullContent .= $delta;
                yield $delta;
            }
        });

        \App\Models\AiChatMessage::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'role' => 'user',
            'content' => $message,
        ]);

        \App\Models\AiChatMessage::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'role' => 'assistant',
            'content' => $fullContent,
            'tokens_used' => str_word_count($fullContent),
        ]);
    }
}