<?php

namespace Tests\Feature\Modules\Documents;

use App\Models\User;
use App\Modules\Documents\Models\Document;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    config([
        'services.doc_ai.base_url' => 'https://api.test-ai.test/v1',
        'services.doc_ai.api_key' => 'doc-secret-key',
        'services.doc_ai.model' => 'vision-model',
        'services.doc_ai.timeout' => 45,
        'services.doc_ai.fallback.base_url' => null,
        'services.doc_ai.fallback.api_key' => null,
        'services.doc_ai.fallback.model' => null,
        'services.deepseek.api_key' => null,
        'services.doc_ai.daily_limit_per_user' => 20,
        'services.doc_ai.daily_limit' => 60,
    ]);

    $this->user = User::factory()->create(['ai_document_consent_at' => now()]);
    $this->vehicle = Vehicle::factory()
        ->for(Garage::factory()->for($this->user))
        ->create(['plate' => '1234ABC', 'vin' => 'WVWZZZ1KZAW000001']);

    $this->fakeModel = function (array|string $data, int $status = 200, array $usage = []) {
        $content = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);

        Http::fake([
            'api.test-ai.test/*' => Http::response([
                'choices' => [['message' => ['content' => $content], 'finish_reason' => 'stop']],
                'usage' => $usage ?: ['prompt_tokens' => 100, 'completion_tokens' => 50, 'total_tokens' => 150],
            ], $status),
        ]);
    };

    $this->analyze = fn (?User $actor = null, string $tipo = 'ficha', ?UploadedFile $file = null) => $this->actingAs($actor ?? $this->user)
        ->post(
            route('documents.read.analyze', $this->vehicle),
            ['tipo' => $tipo, 'file' => $file ?? UploadedFile::fake()->image('documento.jpg', 200, 200)],
            ['Accept' => 'application/json'],
        );
});

test('una respuesta con JSON roto da un error claro y no registra el contenido ni la clave', function () {
    Log::spy();
    ($this->fakeModel)('Factura de 1234ABC con clave doc-secret-key {roto');

    $response = ($this->analyze)();

    $response->assertStatus(422)
        ->assertJsonPath('message', 'No se ha podido leer la ficha técnica. Prueba con otra foto o rellena los datos a mano.');
    expect($response->getContent())->not->toContain('doc-secret-key');

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context = []) {
        $logged = json_encode([$message, $context], JSON_UNESCAPED_UNICODE);

        return ($context['reason'] ?? null) === 'invalid_content'
            && ! str_contains($logged, '1234ABC')
            && ! str_contains($logged, 'doc-secret-key')
            && ! str_contains($logged, 'Factura de');
    });

    Http::assertSentCount(1);
    expect(Document::count())->toBe(0);
});

test('si el proveedor principal devuelve 429 usa el de respaldo', function () {
    config([
        'services.doc_ai.fallback.base_url' => 'https://api.respaldo.test/v1',
        'services.doc_ai.fallback.api_key' => 'fallback-secret-key',
        'services.doc_ai.fallback.model' => 'fallback-model',
    ]);

    Http::fake([
        'api.test-ai.test/*' => Http::response(['error' => ['message' => 'Too many requests']], 429),
        'api.respaldo.test/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['marca' => 'Seat', 'modelo' => 'León'])], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 20, 'total_tokens' => 30],
        ]),
    ]);

    $response = ($this->analyze)()->assertOk();

    expect($response->json('proveedor'))->toBe('doc_ai_respaldo')
        ->and($response->json('datos.marca'))->toBe('Seat')
        ->and($response->getContent())->not->toContain('fallback-secret-key')
        ->and($response->getContent())->not->toContain('doc-secret-key');

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request->url() === 'https://api.respaldo.test/v1/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer fallback-secret-key')
        && $request['model'] === 'fallback-model');
});

test('si DOC_AI_KEY está vacía usa la configuración deepseek que ya existe', function () {
    config([
        'services.doc_ai.api_key' => null,
        'services.deepseek.api_key' => 'deepseek-secret-key',
        'services.deepseek.base_url' => 'https://api.deepseek.com',
        'services.deepseek.model' => 'deepseek-flash',
    ]);

    Http::fake([
        'api.deepseek.com/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['marca' => 'Seat'])], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 20, 'total_tokens' => 30],
        ]),
    ]);

    $response = ($this->analyze)()->assertOk();

    expect($response->json('proveedor'))->toBe('deepseek');

    Http::assertSent(fn ($request) => $request->url() === 'https://api.deepseek.com/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer deepseek-secret-key')
        && $request['model'] === 'deepseek-flash'
        && ($request['thinking']['type'] ?? null) === 'disabled');
});

test('sin ninguna clave no llama al proveedor y avisa de que no está disponible', function () {
    config(['services.doc_ai.api_key' => null, 'services.deepseek.api_key' => null]);
    Http::fake();

    ($this->analyze)()
        ->assertStatus(503)
        ->assertJsonPath('message', 'El lector de documentos no está disponible.');

    Http::assertNothingSent();
});

test('sin permiso de IA para documentos responde 403 y no llama al proveedor', function () {
    $this->user->forceFill(['ai_document_consent_at' => null])->save();
    Http::fake();

    ($this->analyze)($this->user->fresh())
        ->assertForbidden()
        ->assertJsonPath('message', 'Para leer documentos con IA, acepta antes el aviso de privacidad.');

    Http::assertNothingSent();
});

test('otro usuario no puede leer documentos de este coche', function () {
    $other = User::factory()->create(['ai_document_consent_at' => now()]);
    Http::fake();

    ($this->analyze)($other)->assertForbidden();

    Http::assertNothingSent();
});

test('el límite diario por usuario corta las lecturas', function () {
    config(['services.doc_ai.daily_limit_per_user' => 1, 'services.doc_ai.daily_limit' => 100]);
    ($this->fakeModel)(['marca' => 'Seat']);

    ($this->analyze)()->assertOk();
    ($this->analyze)()
        ->assertStatus(429)
        ->assertJsonPath('message', 'Has llegado al límite de lecturas de documentos de hoy. Prueba mañana o rellena los datos a mano.');

    Http::assertSentCount(1);
});

test('el límite diario global corta las lecturas de otro usuario', function () {
    config(['services.doc_ai.daily_limit_per_user' => 100, 'services.doc_ai.daily_limit' => 1]);
    ($this->fakeModel)(['marca' => 'Seat']);

    ($this->analyze)()->assertOk();

    $other = User::factory()->create(['ai_document_consent_at' => now()]);
    $otherVehicle = Vehicle::factory()->for(Garage::factory()->for($other))->create(['plate' => '5678DEF']);

    $this->actingAs($other)
        ->post(route('documents.read.analyze', $otherVehicle), [
            'tipo' => 'ficha',
            'file' => UploadedFile::fake()->image('documento.jpg', 200, 200),
        ], ['Accept' => 'application/json'])
        ->assertStatus(429)
        ->assertJsonPath('message', 'Hoy se han agotado las lecturas de documentos con IA. Prueba mañana o rellena los datos a mano.');

    Http::assertSentCount(1);
});

test('un PDF con texto se envía como texto y no como imagen', function () {
    $texto = 'Ficha tecnica Volkswagen Golf 1.9 TDI 105 CV bastidor WVWZZZ1KZAW000001 matricula 1234ABC';
    ($this->fakeModel)(['marca' => 'Volkswagen', 'modelo' => 'Golf', 'bastidor' => 'WVWZZZ1KZAW000001', 'matricula' => '1234ABC']);

    $pdf = UploadedFile::fake()->createWithContent('ficha.pdf', minimalPdf($texto));

    ($this->analyze)(null, 'ficha', $pdf)->assertOk()->assertJsonPath('datos.marca', 'Volkswagen');

    Http::assertSent(function ($request) use ($texto) {
        $user = $request['messages'][1]['content'] ?? [];

        return collect($user)->firstWhere('type', 'image_url') === null
            && str_contains((string) ($user[0]['text'] ?? ''), $texto);
    });
});

test('un PDF escaneado sin texto avisa claro si el servidor no puede convertirlo', function () {
    if (extension_loaded('imagick')) {
        $this->markTestSkipped('Imagick puede convertir el PDF escaneado en este entorno.');
    }

    Http::fake();
    $pdf = UploadedFile::fake()->createWithContent('escaneado.pdf', minimalPdf(''));

    ($this->analyze)(null, 'ficha', $pdf)
        ->assertStatus(422)
        ->assertJsonPath('message', 'Este PDF no tiene texto y el servidor no puede convertirlo a imagen. Haz una foto en JPG del documento.');

    Http::assertNothingSent();
});

test('una foto HEIC avisa claro si el servidor no puede convertirla', function () {
    Http::fake();
    $heic = UploadedFile::fake()->create('foto.heic', 10, 'image/heic');

    ($this->analyze)(null, 'ficha', $heic)
        ->assertStatus(422)
        ->assertJsonPath('message', 'El servidor no puede abrir fotos HEIC. Saca la foto en JPG o PNG.');

    Http::assertNothingSent();
});

function minimalPdf(string $text): string
{
    $stream = $text === '' ? '' : 'BT /F1 12 Tf 72 720 Td ('.$text.') Tj ET';
    $objects = [
        "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
        "4 0 obj\n<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream\nendobj\n",
        "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    foreach ($objects as $object) {
        $offsets[] = strlen($pdf);
        $pdf .= $object;
    }

    $xref = strlen($pdf);
    $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    return $pdf.'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";
}
