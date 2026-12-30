<?php

namespace App\Modules\Maintenance\Services;

use App\Modules\Documents\Support\DocumentInput;
use App\Modules\Documents\Support\DocumentPrompt;
use App\Modules\Documents\Support\DocumentReadingResult;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use App\Services\MistralService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiDocumentReader implements DocumentReaderInterface
{
    private const MAX_TOKENS = 1024;

    private const PROVIDERS = ['deepseek', 'mistral', 'openrouter'];

    private const FALLBACK_STATUSES = [401, 402, 429, 500, 502, 503, 504];

    public function __construct(private MistralService $mistral) {}

    public function read(string $imagePath, string $mime): array
    {
        $contents = file_get_contents($imagePath);

        if ($contents === false) {
            throw new DocumentReadingException('No se ha podido leer la foto de la factura.');
        }

        return $this->analyze(DocumentInput::image($contents, $mime), 'factura')->data;
    }

    public function analyze(DocumentInput $input, string $type): DocumentReadingResult
    {
        $type = in_array($type, DocumentPrompt::TYPES, true) ? $type : 'factura';
        $candidates = $this->candidates();

        if ($candidates === []) {
            throw new DocumentReadingException($this->unavailableMessage($type), 503);
        }

        $start = hrtime(true);

        foreach ($candidates as $provider) {
            $config = $this->providerConfig($provider);
            $key = $this->apiKey($provider);

            try {
                $response = $this->send($provider, $config, $key, $input, $type);
            } catch (ConnectionException|RequestException) {
                continue;
            }

            if ($response->failed()) {
                $this->logUnusableResponse($response, 'http_failed');

                if (in_array($response->status(), self::FALLBACK_STATUSES, true)) {
                    continue;
                }

                throw new DocumentReadingException($this->busyMessage($type), 503);
            }

            $content = $response->json('choices.0.message.content');

            if (! is_string($content) || trim($content) === '') {
                $this->logUnusableResponse($response, 'empty_content');

                throw new DocumentReadingException($this->unreadableMessage($type));
            }

            $decoded = $this->decode($content);

            if (! is_array($decoded) || array_is_list($decoded)) {
                $this->logUnusableResponse($response, 'invalid_content');

                throw new DocumentReadingException($this->unreadableMessage($type));
            }

            $usage = is_array($response->json('usage')) ? $response->json('usage') : [];
            $duration = (int) round((hrtime(true) - $start) / 1_000_000);

            return new DocumentReadingResult(
                $decoded,
                $provider,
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
     * @return array<int, string>
     */
    public function candidates(): array
    {
        $primary = strtolower(trim((string) config('services.document_ai.provider', 'deepseek')));

        if (! in_array($primary, self::PROVIDERS, true)) {
            $primary = 'deepseek';
        }

        $fallback = strtolower(trim((string) config('services.document_ai.fallback', '')));
        $names = [$primary];

        if ($fallback !== '' && in_array($fallback, self::PROVIDERS, true) && $fallback !== $primary) {
            $names[] = $fallback;
        }

        return array_values(array_filter($names, fn (string $name) => $this->apiKey($name) !== ''));
    }

    private function apiKey(string $provider): string
    {
        $config = $this->providerConfig($provider);

        return trim((string) ($config['api_key'] ?? ''));
    }

    /**
     * @return array<string, mixed>
     */
    private function providerConfig(string $provider): array
    {
        $config = config(match ($provider) {
            'mistral' => 'services.mistral',
            'openrouter' => 'services.openrouter',
            default => 'services.deepseek',
        }, []);

        return is_array($config) ? $config : [];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function send(string $provider, array $config, string $key, DocumentInput $input, string $type): Response
    {
        if ($provider === 'mistral') {
            return $this->mistral->send($this->messages($type, $input, true), self::MAX_TOKENS, 0, [
                'response_format' => ['type' => 'json_object'],
            ]);
        }

        $timeout = (int) ($config['timeout'] ?? 30);
        $baseUrl = rtrim((string) ($config['base_url'] ?? match ($provider) {
            'openrouter' => 'https://openrouter.ai/api/v1',
            default => 'https://api.deepseek.com',
        }), '/');
        $model = $config['model'] ?? match ($provider) {
            'openrouter' => 'nvidia/nemotron-3.5-super-vl:free',
            default => 'deepseek-flash',
        };

        $payload = [
            'model' => $model,
            'messages' => $this->messages($type, $input, false),
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0,
            'max_tokens' => self::MAX_TOKENS,
            'stream' => false,
        ];

        if ($provider === 'deepseek') {
            $payload['thinking'] = ['type' => 'disabled'];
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
    private function messages(string $type, DocumentInput $input, bool $mistralFormat): array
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
                ['type' => 'image_url', 'image_url' => $mistralFormat ? $dataUrl : ['url' => $dataUrl]],
            ]],
        ];
    }

    private function logUnusableResponse(Response $response, string $reason): void
    {
        Log::warning('El lector de documentos ha devuelto una respuesta inservible.', [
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
