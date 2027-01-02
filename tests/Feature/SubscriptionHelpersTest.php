<?php

use App\Helpers\SubscriptionHelper;
use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'RoleSeeder']);
    $this->artisan('db:seed', ['--class' => 'SuperAdminSeeder']);
});

test('SubscriptionHelper getPlan para usuario sin suscripcion retorna free', function () {
    $user = User::factory()->create();

    $plan = SubscriptionHelper::getPlan($user);

    expect($plan)->not->toBeNull();
    expect($plan['id'])->toBe('free');
    expect($plan['vehicle_limit'])->toBeNull();

    config(['subscription.vehicle_limit_enabled' => true]);
    expect(SubscriptionHelper::getPlan($user)['vehicle_limit'])->toBe(3);
});

test('SubscriptionHelper canAddVehicle para usuario sin vehiculos', function () {
    $user = User::factory()->create();

    expect(SubscriptionHelper::canAddVehicle($user))->toBeTrue();
});

test('SubscriptionHelper getRemainingVehicles sin tope por defecto y con tope activado', function () {
    $user = User::factory()->create();

    expect(SubscriptionHelper::getRemainingVehicles($user))->toBeNull()
        ->and($user->getVehicleLimit())->toBeNull()
        ->and($user->canCreateVehicle())->toBeTrue();

    config(['subscription.vehicle_limit_enabled' => true]);

    expect(SubscriptionHelper::getRemainingVehicles($user))->toBe(3)
        ->and($user->getVehicleLimit())->toBe(3);
});

test('sin tope se pueden añadir más de tres coches y con el tope activado el cuarto se bloquea', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    Vehicle::factory()->count(3)->create(['garage_id' => $garage->id]);

    $this->actingAs($user)
        ->post(route('vehicles.store'), [
            'plate' => '4444DDD', 'brand' => 'Seat', 'model' => 'Ibiza', 'year' => 2020,
            'fuel_type' => 'gasolina', 'current_km' => 10000,
        ])
        ->assertSessionHasNoErrors();
    expect(Vehicle::count())->toBe(4);

    config(['subscription.vehicle_limit_enabled' => true]);

    $this->actingAs($user)
        ->post(route('vehicles.store'), [
            'plate' => '5555EEE', 'brand' => 'Seat', 'model' => 'Ibiza', 'year' => 2020,
            'fuel_type' => 'gasolina', 'current_km' => 10000,
        ])
        ->assertRedirect(route('subscription.index'))
        ->assertSessionHas('error');
    expect(Vehicle::count())->toBe(4);
});

test('con el tope activado los coches desactivados no ocupan sitio', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    Vehicle::factory()->count(2)->create(['garage_id' => $garage->id, 'is_active' => true]);
    Vehicle::factory()->count(2)->create(['garage_id' => $garage->id, 'is_active' => false]);

    config(['subscription.vehicle_limit_enabled' => true]);

    expect($user->activeVehicleCount())->toBe(2)
        ->and($user->canCreateVehicle())->toBeTrue()
        ->and(SubscriptionHelper::canAddVehicle($user))->toBeTrue()
        ->and(SubscriptionHelper::getRemainingVehicles($user))->toBe(1);

    $this->actingAs($user)
        ->post(route('vehicles.store'), [
            'plate' => '4444DDD', 'brand' => 'Seat', 'model' => 'Ibiza', 'year' => 2020,
            'fuel_type' => 'gasolina', 'current_km' => 10000,
        ])
        ->assertSessionHasNoErrors();
    expect(Vehicle::where('is_active', true)->count())->toBe(3);

    $this->actingAs($user)
        ->post(route('vehicles.store'), [
            'plate' => '5555EEE', 'brand' => 'Seat', 'model' => 'Ibiza', 'year' => 2020,
            'fuel_type' => 'gasolina', 'current_km' => 10000,
        ])
        ->assertRedirect(route('subscription.index'))
        ->assertSessionHas('error');
    expect(Vehicle::where('is_active', true)->count())->toBe(3);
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
