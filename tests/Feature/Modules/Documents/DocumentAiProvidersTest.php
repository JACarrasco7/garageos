<?php

namespace Tests\Feature\Modules\Documents;

use App\Mail\DocumentAiAlertMail;
use App\Modules\Documents\Support\DocumentAiStats;
use App\Modules\Documents\Support\DocumentInput;
use App\Modules\Maintenance\Exceptions\DocumentReadingException;
use App\Modules\Maintenance\Services\AiDocumentReader;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;

beforeEach(function () {
    Cache::flush();
    config([
        'services.deepseek.api_key' => null,
        'services.deepseek.base_url' => 'https://api.deepseek.test/v1',
        'services.deepseek.model' => 'deepseek-flash',
        'services.document_ai.openrouter.key' => null,
        'services.document_ai.openrouter.base_url' => 'https://openrouter.test/api/v1',
        'services.document_ai.openrouter.models' => 'auto',
        'services.document_ai.openrouter.max_models' => 4,
        'services.document_ai.admin_email' => 'admin@garageos.test',
        'services.document_ai.total_budget_seconds' => 45,
        'services.document_ai.attempt_timeout_seconds' => 15,
        'services.document_ai.deepseek_reserve_seconds' => 12,
        'services.document_ai.deepseek_daily_alert' => 20,
        'services.document_ai.daily_limit_per_user' => 20,
        'services.document_ai.daily_limit' => 60,
    ]);
    Mail::fake();
    $this->reader = fn () => app(AiDocumentReader::class);
    $this->input = fn () => DocumentInput::image('bytes-de-prueba', 'image/jpeg');
});

function openRouterModel(string $id, bool $free = true, bool $image = true): array
{
    return [
        'id' => $id,
        'pricing' => ['prompt' => $free ? '0' : '0.001', 'completion' => $free ? '0' : '0.002'],
        'architecture' => ['input_modalities' => $image ? ['text', 'image'] : ['text']],
    ];
}

function okResponse(array $data = ['marca' => 'Seat', 'modelo' => 'León']): array
{
    return [
        'choices' => [['message' => ['content' => json_encode($data, JSON_UNESCAPED_UNICODE)]]],
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5, 'total_tokens' => 15],
    ];
}

test('recorre en orden router, gratuitos preferidos y DeepSeek, sin repetir modelo', function () {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.deepseek.api_key' => 'ds-secret-key',
    ]);

    $calls = [];
    $models = [
        openRouterModel('otro/vision:free'),
        openRouterModel('nvidia/nemotron-3.5-super-vl:free'),
        openRouterModel('google/gemma-4-31b-it:free'),
        openRouterModel('google/gemma-4-26b-a4b-it:free'),
        openRouterModel('google/gemma-4-26b-a4b-it:free'),
        openRouterModel('pago/vision', free: false),
        openRouterModel('gratis/solo-texto:free', image: false),
    ];

    Http::fake(function (Request $request, array $options) use (&$calls, $models) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => $models]);
        }

        $calls[] = ['model' => $request['model'], 'url' => $request->url(), 'timeout' => $options['timeout'] ?? null];

        return match ($request['model']) {
            'openrouter/free' => Http::response(['error' => 'sin cupo'], 429),
            'google/gemma-4-26b-a4b-it:free' => Http::response(['choices' => [['message' => ['content' => 'no json']]]]),
            'nvidia/nemotron-3.5-super-vl:free' => Http::response(['choices' => [['message' => ['content' => '']]]]),
            'google/gemma-4-31b-it:free' => Http::response(['error' => 'fallo'], 500),
            'otro/vision:free' => Http::response(['error' => 'fallo'], 500),
            'deepseek-flash' => Http::response(okResponse(['marca' => 'Seat', 'modelo' => 'León'])),
            default => Http::response(okResponse()),
        };
    });

    $result = ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($result->provider)->toBe('deepseek')
        ->and($result->model)->toBe('deepseek-flash')
        ->and($result->data['marca'])->toBe('Seat')
        ->and(array_column($calls, 'model'))->toBe([
            'openrouter/free',
            'google/gemma-4-26b-a4b-it:free',
            'nvidia/nemotron-3.5-super-vl:free',
            'google/gemma-4-31b-it:free',
            'otro/vision:free',
            'deepseek-flash',
        ]);
});

test('si la lista de modelos falla usa los preferidos', function () {
    config(['services.document_ai.openrouter.key' => 'or-secret-key']);

    $calls = [];
    Http::fake(function (Request $request) use (&$calls) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['error' => 'caido'], 500);
        }

        $calls[] = $request['model'];

        return $request['model'] === 'google/gemma-4-26b-a4b-it:free'
            ? Http::response(okResponse())
            : Http::response(['error' => 'fallo'], 500);
    });

    ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($calls)->toBe(['openrouter/free', 'google/gemma-4-26b-a4b-it:free']);
});

test('la lista de modelos gratuitos se guarda 24 horas en cache', function () {
    config(['services.document_ai.openrouter.key' => 'or-secret-key']);

    $listCalls = 0;
    Http::fake(function (Request $request) use (&$listCalls) {
        if (str_ends_with($request->url(), '/models')) {
            $listCalls++;

            return Http::response(['data' => [openRouterModel('google/gemma-4-26b-a4b-it:free')]]);
        }

        return Http::response(okResponse());
    });

    ($this->reader)()->analyze(($this->input)(), 'ficha');
    ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($listCalls)->toBe(1);

    $this->travel(24)->hours();
    $this->travel(1)->minutes();
    Cache::flush();
    ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($listCalls)->toBe(2);
});

test('si la variable de modelos no es auto usa exactamente esa lista', function () {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.models' => 'mia/uno:free, mia/dos:free',
    ]);

    $calls = [];
    Http::fake(function (Request $request) use (&$calls) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => [openRouterModel('otro/vision:free')]]);
        }

        $calls[] = $request['model'];

        return $request['model'] === 'mia/dos:free'
            ? Http::response(okResponse())
            : Http::response(['error' => 'fallo'], 500);
    });

    ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($calls)->toBe(['openrouter/free', 'mia/uno:free', 'mia/dos:free']);
});

test('respeta el maximo de modelos gratuitos', function () {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.max_models' => 2,
    ]);

    $calls = [];
    $models = [
        openRouterModel('otro/uno:free'),
        openRouterModel('otro/dos:free'),
        openRouterModel('otro/tres:free'),
    ];

    Http::fake(function (Request $request) use (&$calls, $models) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => $models]);
        }

        $calls[] = $request['model'];

        return Http::response(['error' => 'fallo'], 500);
    });

    expect(fn () => ($this->reader)()->analyze(($this->input)(), 'ficha'))->toThrow(DocumentReadingException::class);

    expect($calls)->toBe(['openrouter/free', 'otro/uno:free', 'otro/dos:free']);
});

test('pasa al siguiente modelo con 401, 402, 403, 429, 500 y 503', function (int $status) {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.models' => 'modelo/segundo:free',
    ]);

    Http::fake(function (Request $request) use ($status) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => []]);
        }

        return $request['model'] === 'modelo/segundo:free'
            ? Http::response(okResponse())
            : Http::response(['error' => 'fallo'], $status);
    });

    $result = ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($result->provider)->toBe('openrouter')
        ->and($result->model)->toBe('modelo/segundo:free');
})->with([401, 402, 403, 429, 500, 503]);

test('pasa al siguiente modelo con timeout, respuesta vacia o JSON invalido', function (string $case) {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.models' => 'modelo/segundo:free',
    ]);

    Http::fake(function (Request $request) use ($case) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => []]);
        }

        if ($request['model'] === 'modelo/segundo:free') {
            return Http::response(okResponse());
        }

        return match ($case) {
            'timeout' => throw new ConnectionException('tiempo agotado'),
            'vacia' => Http::response(['choices' => [['message' => ['content' => '']]]]),
            default => Http::response(['choices' => [['message' => ['content' => '{roto']]]]),
        };
    });

    $result = ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($result->model)->toBe('modelo/segundo:free');
})->with(['timeout', 'vacia', 'json']);

test('marca el modelo caido 6 horas y openrouter/free solo 10 minutos', function () {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.models' => 'modelo/caido:free',
        'services.deepseek.api_key' => 'ds-secret-key',
    ]);

    $stats = app(DocumentAiStats::class);
    Http::fake(function (Request $request) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => []]);
        }

        return $request['model'] === 'deepseek-flash'
            ? Http::response(okResponse())
            : Http::response(['error' => 'fallo'], 500);
    });

    ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($stats->isModelFailed('openrouter', 'openrouter/free'))->toBeTrue()
        ->and($stats->isModelFailed('openrouter', 'modelo/caido:free'))->toBeTrue()
        ->and($stats->isModelFailed('deepseek', 'deepseek-flash'))->toBeFalse();

    $this->travel(11)->minutes();
    expect($stats->isModelFailed('openrouter', 'openrouter/free'))->toBeFalse()
        ->and($stats->isModelFailed('openrouter', 'modelo/caido:free'))->toBeTrue();

    $this->travel(6)->hours();
    $this->travel(1)->minutes();
    expect($stats->isModelFailed('openrouter', 'modelo/caido:free'))->toBeFalse();
});

test('un modelo caido no se vuelve a intentar', function () {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.models' => 'modelo/uno:free',
        'services.deepseek.api_key' => 'ds-secret-key',
    ]);

    $calls = [];
    Http::fake(function (Request $request) use (&$calls) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => []]);
        }

        $calls[] = $request['model'];

        return Http::response(['error' => 'fallo'], 500);
    });

    foreach ([1, 2] as $ignored) {
        try {
            ($this->reader)()->analyze(($this->input)(), 'ficha');
        } catch (DocumentReadingException) {
        }
    }

    expect($calls)->toBe(['openrouter/free', 'modelo/uno:free', 'deepseek-flash']);
});

test('DeepSeek usa deepseek-flash, temperatura 0, json_object y thinking desactivado', function () {
    config(['services.deepseek.api_key' => 'ds-secret-key']);

    $payload = null;
    Http::fake(function (Request $request) use (&$payload) {
        $payload = $request->data();

        return Http::response(okResponse());
    });

    ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($payload['model'])->toBe('deepseek-flash')
        ->and($payload['temperature'])->toBe(0)
        ->and($payload['response_format'])->toBe(['type' => 'json_object'])
        ->and($payload['thinking'])->toBe(['type' => 'disabled']);
});

test('el tope de tiempo no pasa de 45 segundos, 15 por intento y reserva 12 para DeepSeek', function () {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.models' => 'modelo/uno:free,modelo/dos:free',
        'services.deepseek.api_key' => 'ds-secret-key',
    ]);

    $timeouts = [];
    Http::fake(function (Request $request, array $options) use (&$timeouts) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => []]);
        }

        $timeouts[$request['model']] = $options['timeout'] ?? null;

        return Http::response(okResponse());
    });

    $started = microtime(true);
    ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($timeouts['openrouter/free'])->toBeLessThanOrEqual(15)
        ->and($timeouts['openrouter/free'])->toBe(15)
        ->and(microtime(true) - $started)->toBeLessThan(45);
});

test('si los intentos consumen el tiempo reservado ya no lanza el siguiente gratuito', function () {
    config([
        'services.document_ai.openrouter.key' => 'or-secret-key',
        'services.document_ai.openrouter.models' => 'modelo/uno:free,modelo/dos:free',
        'services.deepseek.api_key' => 'ds-secret-key',
        'services.document_ai.total_budget_seconds' => 3,
        'services.document_ai.attempt_timeout_seconds' => 1,
        'services.document_ai.deepseek_reserve_seconds' => 1,
    ]);

    $calls = [];
    Http::fake(function (Request $request) use (&$calls) {
        if (str_ends_with($request->url(), '/models')) {
            return Http::response(['data' => []]);
        }

        $calls[] = $request['model'];

        if ($request['model'] === 'openrouter/free') {
            usleep(1_100_000);

            return Http::response(['error' => 'fallo'], 500);
        }

        return Http::response(okResponse());
    });

    $result = ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($calls)->toBe(['openrouter/free', 'deepseek-flash'])
        ->and($result->provider)->toBe('deepseek');
});

test('el registro del canal documentos lleva proveedor, modelo, codigo, duracion y motivo sin contenido ni claves', function () {
    config([
        'services.deepseek.api_key' => 'ds-secret-key',
    ]);

    $logger = Mockery::mock();
    $logged = [];
    $logger->shouldReceive('info')->andReturnUsing(function (string $message, array $context) use (&$logged) {
        $logged[] = [$message, $context];
    });
    Log::shouldReceive('channel')->with('documentos')->andReturn($logger);

    Http::fake(function () {
        return Http::response([
            'choices' => [['message' => ['content' => json_encode(['marca' => 'Seat', 'matricula' => '1234BCD'])]]],
        ]);
    });

    ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($logged)->toHaveCount(1)
        ->and($logged[0][1])->toMatchArray([
            'proveedor' => 'deepseek',
            'modelo' => 'deepseek-flash',
            'codigo' => 200,
            'motivo' => 'ok',
        ])
        ->and(array_keys($logged[0][1]))->toBe(['proveedor', 'modelo', 'codigo', 'duracion_ms', 'motivo'])
        ->and(json_encode($logged))->not->toContain('1234BCD')
        ->and(json_encode($logged))->not->toContain('ds-secret-key');
});

test('manda un correo al administrador una vez por modelo y dia si el modelo queda fallido', function () {
    config(['services.deepseek.api_key' => 'ds-secret-key']);
    Http::fake(fn () => Http::response(['error' => 'caido'], 500));

    foreach ([1, 2] as $ignored) {
        try {
            ($this->reader)()->analyze(($this->input)(), 'ficha');
        } catch (DocumentReadingException) {
        }
    }

    Mail::assertSent(DocumentAiAlertMail::class, fn (DocumentAiAlertMail $mail) => $mail->hasTo('admin@garageos.test')
        && str_contains($mail->alertSubject, 'deepseek/deepseek-flash'));
    Mail::assertSent(DocumentAiAlertMail::class, function (DocumentAiAlertMail $mail) {
        return str_contains($mail->alertSubject, 'deepseek/deepseek-flash');
    }, 1);
});

test('manda correo si no hay modelos gratuitos y tira de DeepSeek', function () {
    config(['services.deepseek.api_key' => 'ds-secret-key']);
    Http::fake(fn () => Http::response(okResponse()));

    $result = ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($result->provider)->toBe('deepseek');
    Mail::assertSent(DocumentAiAlertMail::class, fn (DocumentAiAlertMail $mail) => str_contains($mail->alertSubject, 'no hay modelos gratuitos'));
});

test('manda correo si DeepSeek pasa de 20 usos al dia', function () {
    config(['services.deepseek.api_key' => 'ds-secret-key']);
    Cache::put('document-ai:deepseek-uses:'.now()->toDateString(), 20, 86_400);
    Http::fake(fn () => Http::response(okResponse()));

    ($this->reader)()->analyze(($this->input)(), 'ficha');

    Mail::assertSent(DocumentAiAlertMail::class, fn (DocumentAiAlertMail $mail) => str_contains($mail->alertSubject, 'DeepSeek ha pasado de 20 usos'));
});

test('si el correo falla la lectura sigue', function () {
    config(['services.deepseek.api_key' => 'ds-secret-key', 'services.document_ai.admin_email' => 'admin@garageos.test']);
    Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp caido'));
    Http::fake(fn () => Http::response(okResponse()));

    $result = ($this->reader)()->analyze(($this->input)(), 'ficha');

    expect($result->provider)->toBe('deepseek');
});

test('sin claves no esta disponible y no llama a nada', function () {
    Http::fake();

    expect(($this->reader)()->available())->toBeFalse();

    expect(fn () => ($this->reader)()->analyze(($this->input)(), 'ficha'))
        ->toThrow(DocumentReadingException::class);

    Http::assertNothingSent();
});

test('el lector no lee variables de entorno directamente', function () {
    $source = file_get_contents(app_path('Modules/Maintenance/Services/AiDocumentReader.php'));

    expect($source)->not->toContain('env(')
        ->and($source)->not->toContain('MistralService')
        ->and($source)->not->toContain('mistral')
        ->and($source)->not->toContain('groq');
});

test('documentos:estado muestra los usos y fallos de hoy por modelo', function () {
    $stats = app(DocumentAiStats::class);
    $stats->recordUse('openrouter', 'google/gemma-4-26b-a4b-it:free');
    $stats->recordUse('openrouter', 'google/gemma-4-26b-a4b-it:free');
    $stats->recordFailure('deepseek', 'deepseek-flash');

    $this->artisan('documentos:estado')
        ->expectsOutputToContain('openrouter | google/gemma-4-26b-a4b-it:free: 2 usos, 0 fallos')
        ->expectsOutputToContain('deepseek | deepseek-flash: 0 usos, 1 fallos')
        ->assertSuccessful();
});
