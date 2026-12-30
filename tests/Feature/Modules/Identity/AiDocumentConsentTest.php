<?php

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->user = User::factory()->create();
});

it('guarda el permiso de documentos con IA con su fecha y Configuración lo muestra', function () {
    actingAs($this->user)
        ->postJson(route('ai-document-consent.store'))
        ->assertOk()
        ->assertJsonStructure(['consented_at']);

    $this->user->refresh();

    expect($this->user->ai_document_consent_at)->not->toBeNull()
        ->and($this->user->hasAiDocumentConsent())->toBeTrue();

    actingAs($this->user)
        ->get(route('profile.edit'))
        ->assertInertia(fn ($page) => $page
            ->where('aiDocumentConsentAt', $this->user->ai_document_consent_at->toIso8601String()));
});

it('retira el permiso de documentos con IA y borra la fecha', function () {
    actingAs($this->user)->postJson(route('ai-document-consent.store'))->assertOk();
    $this->user->refresh();

    actingAs($this->user)
        ->delete(route('ai-document-consent.destroy'))
        ->assertRedirect();

    expect($this->user->fresh()->ai_document_consent_at)->toBeNull();
});

it('cada usuario gestiona solo su propio permiso de documentos', function () {
    $other = User::factory()->create();

    actingAs($other)->postJson(route('ai-document-consent.store'))->assertOk();

    expect($other->fresh()->ai_document_consent_at)->not->toBeNull()
        ->and($this->user->fresh()->ai_document_consent_at)->toBeNull();
});

it('la privacidad avisa de que los documentos se envían a un servicio externo de IA', function () {
    config(['services.deepseek.api_key' => 'test-doc-key', 'services.document_ai.openrouter.key' => null]);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('documentReader', true));

    config(['services.deepseek.api_key' => null]);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('documentReader', false));

    $privacy = file_get_contents(resource_path('js/Pages/Legal/Privacy.vue'));
    $read = file_get_contents(resource_path('js/Pages/Documents/Read.vue'));

    expect($privacy)
        ->toContain('servicio externo de IA')
        ->toContain('Tapa antes tu nombre y tu dirección')
        ->toContain('OpenRouter')
        ->toContain('DeepSeek')
        ->toContain('China')
        ->toContain('puede conservar')
        ->and($read)
        ->toContain('servicio externo de IA')
        ->toContain('Tapa antes tu nombre y tu dirección')
        ->toContain('OpenRouter')
        ->toContain('DeepSeek')
        ->toContain('China')
        ->toContain('puede conservar');
});
