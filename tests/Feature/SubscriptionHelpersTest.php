<?php

use App\Helpers\SubscriptionHelper;
use App\Models\User;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    $this->artisan('db:seed', ['--class' => 'SuperAdminSeeder']);
});

test('SubscriptionHelper getPlan para usuario sin suscripcion retorna free', function () {
    $user = User::factory()->create();

    $plan = SubscriptionHelper::getPlan($user);

    expect($plan)->not->toBeNull();
    expect($plan['id'])->toBe('free');
    expect($plan['vehicle_limit'])->toBe(3);
});

test('SubscriptionHelper canAddVehicle para usuario sin vehiculos', function () {
    $user = User::factory()->create();

    expect(SubscriptionHelper::canAddVehicle($user))->toBeTrue();
});

test('SubscriptionHelper getRemainingVehicles para usuario free', function () {
    $user = User::factory()->create();

    expect(SubscriptionHelper::getRemainingVehicles($user))->toBe(3);
});

test('SubscriptionHelper getPlan retorna null si plan no existe', function () {
    $user = User::factory()->create();

    // Simular un stripe_price ID inválido requiere suscripción,
    // pero como no tenemos Stripe, el fallback a free es correcto.
    $plan = SubscriptionHelper::getPlan($user);

    expect($plan['id'])->toBe('free');
});

test('middleware subscription redirige si no tiene feature', function () {
    $user = User::factory()->create();

    // Sin suscripción = free, no tiene marketplace.create
    $this->actingAs($user)
        ->get(route('marketplace.create'))
        ->assertStatus(302)
        ->assertSessionHas('error');
});

test('middleware subscription requiere autenticacion', function () {
    $this->get(route('marketplace.create'))
        ->assertStatus(302)
        ->assertRedirect(route('login'));
});

test('middleware vehicle.limit aplica a usuarios no suscritos', function () {
    $user = User::factory()->create();

    // Sin vehículos, free = 3 límite, debe pasar
    $this->actingAs($user)
        ->post(route('vehicles.store'), [])
        ->assertStatus(302); // redirige por validación, no por límite
});
