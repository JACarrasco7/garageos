<?php

namespace App\Modules\Maintenance\Services;

use App\Modules\Documents\Support\DocumentFilePreparer;
use App\Modules\Documents\Support\DocumentInput;
use App\Modules\Documents\Support\DocumentPrompt;
use App\Modules\Documents\Support\DocumentReadingResult;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiDocumentReader implements DocumentReaderInterface
{
    private const DEEPSEEK_MAX_TOKENS = 1024;

    private const RETRYABLE_STATUSES = [401, 402, 429];

    public function __construct(private DocumentFilePreparer $preparer) {}

    public function read(string $imagePath, string $mime): array
    {
        $extension = match (strtolower($mime)) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $input = $this->preparer->preparePath($imagePath, "factura.{$extension}", $mime);

        return $this->analyze($input, 'factura')->data;
    }

    public function analyze(DocumentInput $input, string $type): DocumentReadingResult
    {
        $type = in_array($type, DocumentPrompt::TYPES, true) ? $type : 'factura';
        $candidates = $this->candidates();

        if ($candidates === []) {
            throw new DocumentReadingException($this->unavailableMessage($type), 503);
        }

        $started = hrtime(true);

        foreach ($candidates as $index => $provider) {
            $hasFallback = isset($candidates[$index + 1]);

            try {
                $response = $this->send($provider, $input, $type);
            } catch (ConnectionException|RequestException $exception) {
                Log::warning('El lector de documentos no ha podido conectar con el proveedor.', [
                    'provider' => $provider['label'],
                    'reason' => 'connection',
                ]);

                if ($hasFallback) {
                    continue;
                }

                throw new DocumentReadingException($this->busyMessage($type), 503, $exception);
            }

            if ($response->failed()) {
                $this->logUnusableResponse($response, $provider['label'], 'http_failed');

                if ($this->retryable($response->status()) && $hasFallback) {
                    continue;
                }

                throw new DocumentReadingException($this->busyMessage($type), 503);
            }

            $content = $response->json('choices.0.message.content');

            if (! is_string($content) || trim($content) === '') {
                $this->logUnusableResponse($response, $provider['label'], 'empty_content');

                throw new DocumentReadingException($this->unreadableMessage($type));
            }

            $decoded = $this->decode($content);

            if (! is_array($decoded) || array_is_list($decoded)) {
                $this->logUnusableResponse($response, $provider['label'], 'invalid_content');

                throw new DocumentReadingException($this->unreadableMessage($type));
            }

            $usage = is_array($response->json('usage')) ? $response->json('usage') : [];
            $duration = (int) round((hrtime(true) - $started) / 1_000_000);

            return new DocumentReadingResult(
                $decoded,
                $provider['label'],
                (int) ($usage['prompt_tokens'] ?? 0),
                (int) ($usage['completion_tokens'] ?? 0),
                (int) ($usage['total_tokens'] ?? 0),
                $duration,
            );
        }

        throw new DocumentReadingException($this->busyMessage($type), 503);
    }

    public function available(): bool
    {
        return $this->candidates() !== [];
    }

    /**
     * @return array<int, array{label: string, api_key: string, base_url: string, model: string, timeout: int, max_tokens: int}>
     */
    private function candidates(): array
    {
        $providers = [];
        $docKey = config('services.doc_ai.api_key');

        if (is_string($docKey) && trim($docKey) !== '') {
            $providers[] = [
                'label' => 'doc_ai',
                'api_key' => trim($docKey),
                'base_url' => $this->configured('services.doc_ai.base_url', 'https://api.deepseek.com'),
                'model' => $this->configured('services.doc_ai.model', 'deepseek-flash'),
                'timeout' => max(1, (int) config('services.doc_ai.timeout', 45)),
                'max_tokens' => max(1, (int) config('services.doc_ai.max_tokens', 2048)),
            ];
        } else {
            $deepKey = config('services.deepseek.api_key');

            if (is_string($deepKey) && trim($deepKey) !== '') {
                $providers[] = [
                    'label' => 'deepseek',
                    'api_key' => trim($deepKey),
                    'base_url' => $this->configured('services.deepseek.base_url', 'https://api.deepseek.com'),
                    'model' => $this->configured('services.deepseek.model', 'deepseek-flash'),
                    'timeout' => max(1, (int) config('services.deepseek.timeout', 30)),
                    'max_tokens' => self::DEEPSEEK_MAX_TOKENS,
                ];
            }
        }

        $fallbackKey = config('services.doc_ai.fallback.api_key');

        if (is_string($fallbackKey) && trim($fallbackKey) !== '') {
            $primary = $providers[0] ?? null;
            $fallbackBase = trim((string) config('services.doc_ai.fallback.base_url'));
            $fallbackModel = trim((string) config('services.doc_ai.fallback.model'));

            $providers[] = [
                'label' => 'doc_ai_respaldo',
                'api_key' => trim($fallbackKey),
                'base_url' => $fallbackBase !== '' ? $fallbackBase : ($primary['base_url'] ?? 'https://api.deepseek.com'),
                'model' => $fallbackModel !== '' ? $fallbackModel : ($primary['model'] ?? $this->configured('services.doc_ai.model', 'deepseek-flash')),
                'timeout' => max(1, (int) config('services.doc_ai.timeout', 45)),
                'max_tokens' => max(1, (int) config('services.doc_ai.max_tokens', 2048)),
            ];
        }

        return $providers;
    }

    private function configured(string $key, string $default): string
    {
        $value = trim((string) config($key));

        return $value !== '' ? $value : $default;
    }

    private function retryable(int $status): bool
    {
        return in_array($status, self::RETRYABLE_STATUSES, true) || $status >= 500;
    }

    /**
     * @param  array{label: string, api_key: string, base_url: string, model: string, timeout: int, max_tokens: int}  $provider
     */
    private function send(array $provider, DocumentInput $input, string $type): Response
    {
        $payload = [
            'model' => $provider['model'],
            'messages' => $this->messages($type, $input),
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0,
            'max_tokens' => $provider['max_tokens'],
            'stream' => false,
        ];

        if ($provider['label'] === 'deepseek' || str_contains(strtolower($provider['base_url']), 'deepseek')) {
            $payload['thinking'] = ['type' => 'disabled'];
        }

        return Http::withToken($provider['api_key'])
            ->acceptJson()
            ->timeout($provider['timeout'])
            ->connectTimeout(min(10, $provider['timeout']))
            ->post(rtrim($provider['base_url'], '/').'/chat/completions', $payload);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function messages(string $type, DocumentInput $input): array
    {
        if (! $input->isImage()) {
            return [
                ['role' => 'system', 'content' => DocumentPrompt::system($type)],
                ['role' => 'user', 'content' => [
                    ['type' => 'text', 'text' => DocumentPrompt::userText($type, (string) $input->text)],
                ]],
            ];
        }

        $dataUrl = 'data:'.($input->imageMime ?? 'image/jpeg').';base64,'.base64_encode((string) $input->imageBytes);

        return [
            ['role' => 'system', 'content' => DocumentPrompt::system($type)],
            ['role' => 'user', 'content' => [
                ['type' => 'text', 'text' => DocumentPrompt::userImage($type)],
                ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
            ]],
        ];
    }

    private function logUnusableResponse(Response $response, string $provider, string $reason): void
    {
        Log::warning('El lector de documentos ha devuelto una respuesta inservible.', [
            'provider' => $provider,
            'reason' => $reason,
            'status' => $response->status(),
            'finish_reason' => $response->json('choices.0.finish_reason'),
            'usage' => $response->json('usage'),
        ]);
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
