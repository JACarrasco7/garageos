<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    $this->user = User::factory()->create(['email_verified_at' => now()]);
});

test('los cobros entre usuarios y Stripe Connect están cerrados por defecto', function () {
    expect(config('billing.peer_payments_enabled'))->toBeFalse();

    get('/stripe/connect')->assertNotFound();
    get('/billing')->assertNotFound();

    actingAs($this->user)->get('/stripe/connect')->assertNotFound();
    actingAs($this->user)->get('/billing')->assertNotFound();
    actingAs($this->user)->postJson('/payments', [])->assertNotFound();
    actingAs($this->user)->postJson('/billing/webhook', [])->assertNotFound();
});

test('al activar la opción se abren las rutas de cobros y Stripe Connect', function () {
    config([
        'billing.peer_payments_enabled' => true,
        'services.stripe.secret' => 'sk_test_prueba',
    ]);

    actingAs($this->user)->get('/stripe/connect')->assertOk();
    actingAs($this->user)->get('/billing')->assertOk();
    actingAs($this->user)->postJson('/payments', [])->assertStatus(422);
});

test('la portada tiene nombre de ruta y el webhook de suscripciones es el de Cashier', function () {
    expect(route('home'))->toBe(url('/'));

    $cashierWebhook = Route::getRoutes()->getByName('cashier.webhook');

    expect($cashierWebhook)->not->toBeNull()
        ->and($cashierWebhook->uri())->toBe('stripe/webhook')
        ->and($cashierWebhook->getActionName())->toContain('Laravel\Cashier\Http\Controllers\WebhookController');

    $billingWebhook = Route::getRoutes()->getByName('billing.webhook');

    expect($billingWebhook)->not->toBeNull()
        ->and($billingWebhook->uri())->toBe('billing/webhook')
        ->and($billingWebhook->getActionName())->toContain('StripeWebhookController');
});
