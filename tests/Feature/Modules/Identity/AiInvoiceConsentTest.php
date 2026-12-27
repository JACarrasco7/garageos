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

it('guarda el permiso con la fecha y Configuración lo muestra', function () {
    actingAs($this->user)
        ->postJson(route('ai-invoice-consent.store'))
        ->assertOk()
        ->assertJsonStructure(['consented_at']);

    $this->user->refresh();

    expect($this->user->ai_invoice_consent_at)->not->toBeNull()
        ->and($this->user->hasAiInvoiceConsent())->toBeTrue();

    actingAs($this->user)
        ->get(route('profile.edit'))
        ->assertInertia(fn ($page) => $page
            ->where('aiInvoiceConsentAt', $this->user->ai_invoice_consent_at->toIso8601String()));
});

it('retira el permiso y borra la fecha', function () {
    actingAs($this->user)->postJson(route('ai-invoice-consent.store'))->assertOk();
    $this->user->refresh();

    actingAs($this->user)
        ->delete(route('ai-invoice-consent.destroy'))
        ->assertRedirect();

    expect($this->user->fresh()->ai_invoice_consent_at)->toBeNull();
});

it('cada usuario gestiona solo su propio permiso', function () {
    $other = User::factory()->create();

    actingAs($other)->postJson(route('ai-invoice-consent.store'))->assertOk();

    expect($other->fresh()->ai_invoice_consent_at)->not->toBeNull()
        ->and($this->user->fresh()->ai_invoice_consent_at)->toBeNull();
});

it('al borrar la cuenta desaparece el permiso', function () {
    $this->user->grantAiInvoiceConsent();

    actingAs($this->user)
        ->delete(route('account.delete'), ['current_password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($this->user->id))->toBeNull();
});
