<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MistralService
{
    public function chat(array $messages, ?int $maxTokens = null, ?float $temperature = null): array
    {
        $response = Http::withToken(config('services.mistral.api_key'))
            ->timeout(30)
            ->post(config('services.mistral.base_url').'/chat/completions', [
                'model' => config('services.mistral.model'),
                'messages' => $messages,
                'temperature' => $temperature ?? config('services.mistral.temperature'),
                'max_tokens' => $maxTokens ?? config('services.mistral.max_tokens'),
            ]);

        return $response->throw()->json();
    }
}
