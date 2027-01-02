<?php

use App\Models\User;
use App\Modules\Billing\Models\PaymentIntent;
use App\Modules\Billing\Models\StripeAccount;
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
    actingAs($this->user)->postJson('/payments', [])->assertForbidden();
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

test('S16: las pantallas de cobros usan el mismo menu y estilo que el resto', function () {
    foreach (['Dashboard.vue', 'Invoices.vue', 'StripeConnect.vue'] as $file) {
        $source = file_get_contents(resource_path('js/Pages/Billing/'.$file));

        expect($source)
            ->toContain("import WebLayout from '@/layouts/WebLayout.vue'")
            ->toContain('<WebLayout>')
            ->not->toContain('Dashboard de Pagos')
            ->not->toContain('<h1');
    }
});

test('F18: el boton de poner a la venta solo sale con el mercado encendido', function () {
    $show = file_get_contents(resource_path('js/Pages/Vehicle/Show.vue'));

    expect($show)
        ->toContain('const menu = computed<MenuConfig>(() => ({')
        ->toContain("...((page.props.menu as Partial<MenuConfig> | undefined) ?? {}),")
        ->toContain('v-if="menu.marketEnabled"')
        ->toContain("route('marketplace.create', { vehicle: props.vehicle.id })");
});

test('S15: el aviso de suscripciones usa su propio secreto y no el de cobros', function () {
    expect(config('cashier.webhook.secret'))->toBe(env('STRIPE_SUBSCRIPTION_WEBHOOK_SECRET'))
        ->and(config('services.stripe.webhook.secret'))->toBe(env('STRIPE_WEBHOOK_SECRET'));
});

test('S15: si ya hay cuenta de cobro conectada no se intenta crear otra', function () {
    config(['billing.peer_payments_enabled' => true, 'services.stripe.secret' => 'sk_test_prueba']);

    StripeAccount::create([
        'user_id' => $this->user->id,
        'stripe_account_id' => 'acct_123',
        'country' => 'ES',
        'business_type' => 'individual',
    ]);

    actingAs($this->user)
        ->post(route('stripe.connect.create'), ['business_type' => 'individual', 'country' => 'ES'])
        ->assertRedirect(route('stripe.connect.onboard', ['account_id' => 'acct_123']));

    expect(StripeAccount::count())->toBe(1);
});

test('S14: un usuario normal no puede crear cobros a mano ni elegir importe, cuenta ni comision', function () {
    config(['billing.peer_payments_enabled' => true, 'services.stripe.secret' => 'sk_test_prueba']);

    actingAs($this->user)
        ->postJson(route('payments.create'), [
            'amount' => 999,
            'currency' => 'EUR',
            'description' => 'Cobro inventado',
            'connected_account_id' => 'acct_ajena',
            'platform_fee_percent' => 0,
        ])
        ->assertForbidden();

    expect(PaymentIntent::count())->toBe(0);
});

test('S14: la comision de la plataforma sale del servidor y no del visitante', function () {
    expect(config('billing.platform_fee_percent'))->toBe(8.00);

    $source = file_get_contents(app_path('Modules/Billing/Http/Controllers/PaymentController.php'));

    expect($source)
        ->toContain('abort_unless($request->user()?->isSuperAdmin(), 403)')
        ->toContain("config('billing.platform_fee_percent'")
        ->not->toContain("validated['platform_fee_percent']")
        ->not->toContain("validated['connected_account_id']");
});

test('F17: la pantalla de cobro recibe el client_secret de Stripe, no el identificador del intento', function () {
    $action = file_get_contents(app_path('Modules/Billing/Actions/CreatePaymentIntentAction.php'));
    $controller = file_get_contents(app_path('Modules/Marketplace/Http/Controllers/MarketplaceController.php'));

    expect($action)->toContain("'client_secret' => \$stripeIntent->client_secret");
    expect($controller)
        ->toContain("'client_secret' => \$intent->metadata['client_secret'] ?? null")
        ->not->toContain("'client_secret' => \$intent->stripe_payment_intent_id");
});
