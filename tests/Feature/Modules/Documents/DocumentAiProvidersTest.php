<?php

namespace Tests\Feature\Modules\Documents;

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    config([
        'services.deepseek.api_key' => null,
        'services.mistral.api_key' => null,
        'services.openrouter.api_key' => null,
        'services.document_ai.provider' => 'deepseek',
        'services.document_ai.fallback' => null,
        'services.document_ai.daily_limit_per_user' => 20,
        'services.document_ai.daily_limit' => 60,
    ]);

    $this->user = User::factory()->create(['ai_document_consent_at' => now()]);
    $this->vehicle = Vehicle::factory()
        ->for(Garage::factory()->for($this->user))
        ->create(['plate' => '1234ABC', 'vin' => 'WVWZZZ1KZAW000001']);

    $this->analyze = fn () => $this->actingAs($this->user)
        ->post(
            route('documents.read.analyze', $this->vehicle),
            ['tipo' => 'ficha', 'file' => UploadedFile::fake()->image('documento.jpg', 200, 200)],
            ['Accept' => 'application/json'],
        );
});

test('si el proveedor principal da 401 o 402 pasa al respaldo', function (int $status) {
    config([
        'services.deepseek.api_key' => 'sk-test-secret-key',
        'services.openrouter.api_key' => 'or-test-key',
        'services.document_ai.fallback' => 'openrouter',
    ]);
    Http::fake([
        'api.deepseek.com/*' => Http::response(['error' => ['message' => 'sin saldo']], $status),
        'openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['marca' => 'Seat', 'modelo' => 'León'])]]],
            'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 5, 'total_tokens' => 10],
        ], 200),
    ]);

    ($this->analyze)()
        ->assertOk()
        ->assertJsonPath('proveedor', 'openrouter')
        ->assertJsonPath('datos.marca', 'Seat')
        ->assertJsonPath('datos.modelo', 'León');

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request->url() === 'https://openrouter.ai/api/v1/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer or-test-key')
        && $request['model'] === 'nvidia/nemotron-3.5-super-vl:free');
})->with([401, 402]);

test('usa el proveedor mistral configurado con su modelo y clave', function () {
    config([
        'services.mistral.api_key' => 'mi-test-key',
        'services.mistral.model' => 'pixtral-test',
        'services.document_ai.provider' => 'mistral',
    ]);
    Http::fake([
        'api.mistral.ai/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['marca' => 'Renault'])]]],
        ], 200),
    ]);

    ($this->analyze)()
        ->assertOk()
        ->assertJsonPath('proveedor', 'mistral')
        ->assertJsonPath('datos.marca', 'Renault');

    Http::assertSent(fn ($request) => $request->url() === 'https://api.mistral.ai/v1/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer mi-test-key')
        && $request['model'] === 'pixtral-test');
});

test('usa openrouter como proveedor principal si así se configura', function () {
    config([
        'services.openrouter.api_key' => 'or-test-key',
        'services.document_ai.provider' => 'openrouter',
    ]);
    Http::fake([
        'openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['marca' => 'Dacia'])]]],
        ], 200),
    ]);

    ($this->analyze)()
        ->assertOk()
        ->assertJsonPath('proveedor', 'openrouter')
        ->assertJsonPath('datos.marca', 'Dacia');

    Http::assertSent(fn ($request) => $request->url() === 'https://openrouter.ai/api/v1/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer or-test-key')
        && $request['model'] === 'nvidia/nemotron-3.5-super-vl:free');
});
