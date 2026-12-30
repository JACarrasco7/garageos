<?php

namespace App\Services;

use App\Modules\Documents\Support\DocumentAiStats;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Asistente con la misma cadena de IA que el lector de documentos: primero
 * OpenRouter (modelos gratuitos) y, si no responde, DeepSeek con su tope diario.
 */
class AiChatService
{
    private const ROUTER_MODEL = 'openrouter/free';

    public function __construct(private DocumentAiStats $stats) {}

    public function available(): bool
    {
        return $this->candidates() !== [];
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{reply: string, tokens: int}
     */
    public function chat(array $messages): array
    {
        $candidates = $this->candidates();

        if ($candidates === []) {
            throw new RuntimeException('No hay ningún proveedor de IA configurado para el asistente.');
        }

        $deadline = microtime(true) + (float) config('services.assistant.total_budget_seconds', 35);
        $attemptTimeout = max(1, (int) config('services.assistant.attempt_timeout_seconds', 20));

        foreach ($candidates as $candidate) {
            $provider = $candidate['provider'];
            $model = $candidate['model'];

            if ($this->stats->isModelFailed($provider, $model)) {
                continue;
            }

            $remaining = $deadline - microtime(true);

            if ($remaining < 1) {
                break;
            }

            $reply = $this->attempt($provider, $model, $messages, max(1, (int) min($attemptTimeout, floor($remaining))));

            if ($reply !== null) {
                return $reply;
            }
        }

        throw new RuntimeException('El asistente no ha podido responder.');
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{reply: string, tokens: int}|null
     */
    private function attempt(string $provider, string $model, array $messages, int $timeout): ?array
    {
        try {
            $response = $this->send($provider, $model, $messages, $timeout);
        } catch (Throwable) {
            $this->fail($provider, $model);

            return null;
        }

        if ($response->failed()) {
            $this->fail($provider, $model);

            return null;
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            $this->fail($provider, $model);

            return null;
        }

        $this->stats->recordUse($provider, $model);

        if ($provider === 'deepseek') {
            $this->stats->recordDeepseekUse();
        }

        return [
            'reply' => trim($content),
            'tokens' => (int) ($response->json('usage.total_tokens') ?? 0),
        ];
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function send(string $provider, string $model, array $messages, int $timeout): Response
    {
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.3,
            'max_tokens' => (int) config('services.assistant.max_tokens', 512),
            'stream' => false,
        ];

        if ($provider === 'deepseek') {
            $payload['thinking'] = ['type' => 'disabled'];
            $baseUrl = rtrim((string) config('services.deepseek.base_url', 'https://api.deepseek.com'), '/');
            $key = trim((string) config('services.deepseek.api_key', ''));
        } else {
            $baseUrl = rtrim((string) config('services.document_ai.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
            $key = trim((string) config('services.document_ai.openrouter.key', ''));
        }

        return Http::withToken($key)
            ->acceptJson()
            ->timeout($timeout)
            ->connectTimeout(min(10, $timeout))
            ->post($baseUrl.'/chat/completions', $payload);
    }

    private function fail(string $provider, string $model): void
    {
        $this->stats->recordFailure($provider, $model);
        $this->stats->markModelFailed($provider, $model);
    }

    /**
     * @return array<int, array{provider: string, model: string}>
     */
    private function candidates(): array
    {
        $candidates = [];

        if (trim((string) config('services.document_ai.openrouter.key', '')) !== '') {
            $candidates[] = ['provider' => 'openrouter', 'model' => self::ROUTER_MODEL];

            $configured = trim((string) config('services.document_ai.openrouter.models', 'auto'));

            if ($configured !== '' && strtolower($configured) !== 'auto') {
                foreach (array_filter(array_map('trim', explode(',', $configured))) as $model) {
                    $candidates[] = ['provider' => 'openrouter', 'model' => $model];
                }
            }
        }

        $dailyLimit = (int) config('services.deepseek.daily_limit', 20);

        if (trim((string) config('services.deepseek.api_key', '')) !== ''
            && ($dailyLimit <= 0 || $this->stats->deepseekUsesToday() < $dailyLimit)) {
            $candidates[] = ['provider' => 'deepseek', 'model' => (string) config('services.deepseek.model', 'deepseek-flash')];
        }

        return $candidates;
    }
}
