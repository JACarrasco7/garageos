<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class MistralService
{
    public function chat(array $messages, ?int $maxTokens = null, ?float $temperature = null): array
    {
        return $this->send($messages, $maxTokens, $temperature)->throw()->json();
    }

    public function send(array $messages, ?int $maxTokens = null, ?float $temperature = null, array $extra = []): Response
    {
        return $this->client()->post($this->endpoint(), [
            'model' => config('services.mistral.model'),
            'messages' => $messages,
            'temperature' => $temperature ?? config('services.mistral.temperature'),
            'max_tokens' => $maxTokens ?? config('services.mistral.max_tokens'),
            ...$extra,
        ]);
    }

    public function client(): PendingRequest
    {
        $timeout = (int) config('services.mistral.timeout', 30);

        return Http::withToken((string) config('services.mistral.api_key'))
            ->acceptJson()
            ->timeout($timeout)
            ->connectTimeout(min(10, $timeout));
    }

    public function endpoint(): string
    {
        return rtrim((string) config('services.mistral.base_url'), '/').'/chat/completions';
    }
}
