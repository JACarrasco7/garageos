<?php

namespace App\Modules\Maintenance\Services;

use App\Modules\Documents\Support\DocumentAiAlert;
use App\Modules\Documents\Support\DocumentAiStats;
use App\Modules\Documents\Support\DocumentInput;
use App\Modules\Documents\Support\DocumentPrompt;
use App\Modules\Documents\Support\DocumentReadingResult;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Lector único de documentos: primero OpenRouter (router gratuito y modelos
 * gratuitos con imagen) y al final DeepSeek, con un tope total de tiempo.
 */
class AiDocumentReader implements DocumentReaderInterface
{
    private const MAX_TOKENS = 1024;

    private const ROUTER_MODEL = 'openrouter/free';

    private const FREE_MODELS_TTL = 86_400;

    private const LIST_TIMEOUT = 10;

    public function __construct(
        private DocumentAiStats $stats,
        private DocumentAiAlert $alerts,
    ) {}

    public function read(string $imagePath, string $mime): array
    {
        $contents = file_get_contents($imagePath);

        if ($contents === false) {
            throw new DocumentReadingException('No se ha podido leer la foto de la factura.');
        }

        return $this->analyze(DocumentInput::image($contents, $mime), 'factura')->data;
    }

    public function analyze(DocumentInput $input, string $type, ?DocumentInput $second = null, ?float $deadline = null): DocumentReadingResult
    {
        return $this->run($input, $type, [], $second, $deadline ?? $this->deadline());
    }

    public function analyzeAlternative(DocumentInput $input, string $type, array $skip, ?DocumentInput $second = null, ?float $deadline = null): DocumentReadingResult
    {
        return $this->run($input, $type, $skip, $second, $deadline ?? $this->deadline());
    }

    public function available(): bool
    {
        return $this->candidates() !== [];
    }

    /**
     * @param  array<int, string>  $skip
     */
    private function run(DocumentInput $input, string $type, array $skip, ?DocumentInput $second, float $deadline): DocumentReadingResult
    {
        $type = in_array($type, DocumentPrompt::TYPES, true) ? $type : 'factura';
        $candidates = $this->candidates();

        if ($candidates === []) {
            throw new DocumentReadingException($this->unavailableMessage($type), 503);
        }

        $start = hrtime(true);
        $hasDeepSeek = $this->hasCandidate($candidates, 'deepseek');
        $budget = (float) config('services.document_ai.total_budget_seconds', 45);
        $attemptTimeout = max(1, (int) config('services.document_ai.attempt_timeout_seconds', 15));
        $reserve = max(0.0, (float) config('services.document_ai.deepseek_reserve_seconds', 12));
        $startedAt = microtime(true);
        $deadline = min($deadline, $startedAt + $budget);
        $usableFree = false;
        $tried = 0;
        $failures = [];

        foreach ($candidates as $candidate) {
            $provider = $candidate['provider'];
            $model = $candidate['model'];
            $key = $this->stats->modelKey($provider, $model);

            if (in_array($key, $skip, true) || $this->stats->isModelFailed($provider, $model)) {
                continue;
            }

            $remaining = $deadline - microtime(true);
            $reservedForDeepSeek = $provider === 'openrouter' && $hasDeepSeek ? $reserve : 0.0;

            if ($remaining <= 1) {
                break;
            }

            if ($remaining - $reservedForDeepSeek < 1) {
                continue;
            }

            $timeout = (int) min($attemptTimeout, floor($remaining - $reservedForDeepSeek));
            $timeout = max(1, $timeout);
            $tried++;

            if ($provider === 'openrouter') {
                $usableFree = true;
            } elseif ($provider === 'deepseek' && ! $usableFree) {
                $this->alerts->noFreeModels();
            }

            $response = $this->attempt($candidate, $input, $type, $timeout, $second, $start, $failures);

            if ($response instanceof DocumentReadingResult) {
                return $response;
            }
        }

        if (! $usableFree && $hasDeepSeek) {
            $this->alerts->noFreeModels();
        }

        if ($tried === 0) {
            throw new DocumentReadingException($this->busyMessage($type), 503);
        }

        if (in_array('respuesta_vacia', $failures, true) || in_array('json_invalido', $failures, true)) {
            throw new DocumentReadingException($this->unreadableMessage($type));
        }

        throw new DocumentReadingException($this->busyMessage($type), 503);
    }

    /**
     * @param  array{provider: string, model: string}  $candidate
     * @param  array<int, string>  $failures
     */
    private function attempt(array $candidate, DocumentInput $input, string $type, int $timeout, ?DocumentInput $second, int $start, array &$failures): ?DocumentReadingResult
    {
        $provider = $candidate['provider'];
        $model = $candidate['model'];
        $startedAt = microtime(true);

        try {
            $response = $this->send($candidate, $input, $second, $type, $timeout);
        } catch (ConnectionException) {
            $duration = $this->milliseconds($startedAt);
            $failures[] = 'timeout';
            $this->fail($provider, $model, null, $duration, 'timeout');

            return null;
        } catch (Throwable) {
            $duration = $this->milliseconds($startedAt);
            $failures[] = 'error_red';
            $this->fail($provider, $model, null, $duration, 'error_red');

            return null;
        }

        $duration = $this->milliseconds($startedAt);

        if ($response->failed()) {
            $status = $response->status();
            $failures[] = 'http_'.$status;
            $this->fail($provider, $model, $status, $duration, 'http_'.$status);

            return null;
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            $failures[] = 'respuesta_vacia';
            $this->fail($provider, $model, $response->status(), $duration, 'respuesta_vacia');

            return null;
        }

        $decoded = $this->decode($content);

        if (! is_array($decoded) || array_is_list($decoded)) {
            $failures[] = 'json_invalido';
            $this->fail($provider, $model, $response->status(), $duration, 'json_invalido');

            return null;
        }

        $this->stats->recordUse($provider, $model);
        $this->log($provider, $model, $response->status(), $duration, 'ok');

        if ($provider === 'deepseek') {
            $uses = $this->stats->recordDeepseekUse();
            $alertAfter = (int) config('services.document_ai.deepseek_daily_alert', 20);

            if ($uses > $alertAfter) {
                $this->alerts->deepseekDailyLimitExceeded($uses);
            }
        }

        $usage = is_array($response->json('usage')) ? $response->json('usage') : [];

        return new DocumentReadingResult(
            $decoded,
            $provider,
            (int) ($usage['prompt_tokens'] ?? 0),
            (int) ($usage['completion_tokens'] ?? 0),
            (int) ($usage['total_tokens'] ?? 0),
            (int) round((hrtime(true) - $start) / 1_000_000),
            $model,
        );
    }

    private function fail(string $provider, string $model, ?int $status, int $duration, string $reason): void
    {
        $this->stats->recordFailure($provider, $model);
        $this->log($provider, $model, $status, $duration, $reason);
        $this->stats->markModelFailed($provider, $model);
        $this->alerts->modelFailed($provider, $model, $reason);
    }

    private function log(string $provider, string $model, ?int $status, int $duration, string $reason): void
    {
        Log::channel('documentos')->info('Lectura de documento', [
            'proveedor' => $provider,
            'modelo' => $model,
            'codigo' => $status,
            'duracion_ms' => $duration,
            'motivo' => $reason,
        ]);
    }

    /**
     * @return array<int, array{provider: string, model: string}>
     */
    public function candidates(): array
    {
        $candidates = [];
        $openRouterKey = $this->openRouterKey();

        if ($openRouterKey !== '') {
            $candidates[] = ['provider' => 'openrouter', 'model' => self::ROUTER_MODEL];

            foreach ($this->openRouterModels() as $model) {
                $candidates[] = ['provider' => 'openrouter', 'model' => $model];
            }
        }

        if ($this->deepSeekKey() !== '') {
            $candidates[] = ['provider' => 'deepseek', 'model' => (string) config('services.deepseek.model', 'deepseek-flash')];
        }

        return $candidates;
    }

    /**
     * @return array<int, string>
     */
    private function openRouterModels(): array
    {
        $configured = trim((string) config('services.document_ai.openrouter.models', 'auto'));
        $max = max(1, (int) config('services.document_ai.openrouter.max_models', 4));

        if ($configured !== '' && strtolower($configured) !== 'auto') {
            return array_values(array_filter(array_map('trim', explode(',', $configured))));
        }

        $models = $this->fetchFreeModels();

        return array_slice($models, 0, $max);
    }

    /**
     * Modelos gratuitos con entrada de imagen de OpenRouter, con los preferidos primero.
     *
     * @return array<int, string>
     */
    private function fetchFreeModels(): array
    {
        $baseUrl = rtrim((string) config('services.document_ai.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
        $cacheKey = 'document-ai:free-models:'.md5($baseUrl);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_string'));
        }

        $preferred = $this->preferredFreeModels();

        try {
            $response = Http::acceptJson()->timeout(self::LIST_TIMEOUT)->get($baseUrl.'/models');

            if ($response->failed()) {
                return $preferred;
            }

            $available = $this->freeImageModels($response->json('data'));

            if ($available === []) {
                return $preferred;
            }

            $ordered = [];

            foreach ($preferred as $model) {
                if (in_array($model, $available, true)) {
                    $ordered[] = $model;
                }
            }

            foreach ($available as $model) {
                if (! in_array($model, $ordered, true)) {
                    $ordered[] = $model;
                }
            }

            Cache::put($cacheKey, $ordered, self::FREE_MODELS_TTL);

            return $ordered;
        } catch (Throwable) {
            return $preferred;
        }
    }

    /**
     * @return array<int, string>
     */
    private function preferredFreeModels(): array
    {
        $preferred = config('services.document_ai.preferred_free_models', []);

        return is_array($preferred) ? array_values(array_filter($preferred, 'is_string')) : [];
    }

    /**
     * @return array<int, string>
     */
    private function freeImageModels(mixed $data): array
    {
        if (! is_array($data)) {
            return [];
        }

        $models = [];

        foreach ($data as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = $item['id'] ?? null;

            if (! is_string($id) || $id === '' || ! $this->isFree($item, $id) || ! $this->acceptsImage($item)) {
                continue;
            }

            $models[] = $id;
        }

        return array_values(array_unique($models));
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function isFree(array $item, string $id): bool
    {
        if (str_ends_with($id, ':free')) {
            return true;
        }

        $pricing = $item['pricing'] ?? null;

        if (! is_array($pricing)) {
            return false;
        }

        $prompt = $pricing['prompt'] ?? null;
        $completion = $pricing['completion'] ?? null;

        return is_numeric($prompt) && is_numeric($completion)
            && (float) $prompt === 0.0 && (float) $completion === 0.0;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function acceptsImage(array $item): bool
    {
        $architecture = $item['architecture'] ?? null;

        if (! is_array($architecture)) {
            return false;
        }

        $modalities = $architecture['input_modalities'] ?? $architecture['modality'] ?? null;

        if (is_string($modalities)) {
            return str_contains($modalities, 'image');
        }

        return is_array($modalities) && in_array('image', $modalities, true);
    }

    private function openRouterKey(): string
    {
        return trim((string) config('services.document_ai.openrouter.key', ''));
    }

    private function deepSeekKey(): string
    {
        return trim((string) config('services.deepseek.api_key', ''));
    }

    /**
     * @param  array<int, array{provider: string, model: string}>  $candidates
     */
    private function hasCandidate(array $candidates, string $provider): bool
    {
        foreach ($candidates as $candidate) {
            if ($candidate['provider'] === $provider) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{provider: string, model: string}  $candidate
     */
    private function send(array $candidate, DocumentInput $input, ?DocumentInput $second, string $type, int $timeout): Response
    {
        $provider = $candidate['provider'];
        $payload = [
            'model' => $candidate['model'],
            'messages' => $this->messages($type, $input, $second),
            'temperature' => 0,
            'max_tokens' => self::MAX_TOKENS,
            'stream' => false,
        ];

        if ($provider === 'deepseek') {
            $payload['response_format'] = ['type' => 'json_object'];
            $payload['thinking'] = ['type' => 'disabled'];
            $baseUrl = rtrim((string) config('services.deepseek.base_url', 'https://api.deepseek.com'), '/');
            $key = $this->deepSeekKey();
        } else {
            $baseUrl = rtrim((string) config('services.document_ai.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
            $key = $this->openRouterKey();
        }

        return Http::withToken($key)
            ->acceptJson()
            ->timeout($timeout)
            ->connectTimeout(min(10, $timeout))
            ->post($baseUrl.'/chat/completions', $payload);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function messages(string $type, DocumentInput $input, ?DocumentInput $second): array
    {
        $parts = $input->inputs();

        if ($second !== null) {
            $parts = [...$parts, ...$second->inputs()];
        }

        $texts = [];
        $images = [];

        foreach ($parts as $part) {
            if (($part['text'] ?? null) !== null) {
                $texts[] = (string) $part['text'];
            }

            if (($part['imageBytes'] ?? null) !== null) {
                $images[] = 'data:'.($part['imageMime'] ?? 'image/jpeg').';base64,'.base64_encode((string) $part['imageBytes']);
            }
        }

        if ($images === []) {
            return [
                ['role' => 'system', 'content' => DocumentPrompt::system($type)],
                ['role' => 'user', 'content' => [
                    ['type' => 'text', 'text' => DocumentPrompt::userText($type, implode("\n---\n", $texts))],
                ]],
            ];
        }

        $content = [
            ['type' => 'text', 'text' => DocumentPrompt::userImage($type, count($images))],
        ];

        foreach ($images as $image) {
            $content[] = ['type' => 'image_url', 'image_url' => ['url' => $image]];
        }

        if ($texts !== []) {
            $content[] = ['type' => 'text', 'text' => "Texto del documento:\n<<<DOCUMENTO\n".implode("\n---\n", $texts)."\nDOCUMENTO>>>"];
        }

        return [
            ['role' => 'system', 'content' => DocumentPrompt::system($type)],
            ['role' => 'user', 'content' => $content],
        ];
    }

    private function deadline(): float
    {
        return microtime(true) + (float) config('services.document_ai.total_budget_seconds', 45);
    }

    private function milliseconds(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
    }

    private function unavailableMessage(string $type): string
    {
        return match ($type) {
            'factura' => 'El lector de facturas no está disponible.',
            default => 'El lector de documentos no está disponible.',
        };
    }

    private function busyMessage(string $type): string
    {
        return match ($type) {
            'factura' => 'El lector de facturas no responde ahora mismo. Prueba de nuevo o rellena los datos a mano.',
            default => 'El lector de documentos no responde ahora mismo. Prueba de nuevo o rellena los datos a mano.',
        };
    }

    private function unreadableMessage(string $type): string
    {
        return match ($type) {
            'ficha' => 'No se ha podido leer la ficha técnica. Prueba con otra foto o rellena los datos a mano.',
            'itv' => 'No se ha podido leer el informe de la ITV. Prueba con otra foto o rellena los datos a mano.',
            default => 'No se ha podido leer la factura. Prueba con otra foto o rellena los datos a mano.',
        };
    }

    private function decode(string $content): mixed
    {
        $content = trim($content);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $content, $matches)) {
            $content = $matches[1];
        }

        $decoded = json_decode($content, true);

        if (! is_array($decoded) && preg_match('/\{.*\}/s', $content, $matches)) {
            $decoded = json_decode($matches[0], true);
        }

        return $decoded;
    }
}
