<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;

use function Pest\Laravel\actingAs;

test('el registro tiene tope de intentos por minuto', function () {
    config(['limits.register.per_minute' => 1]);

    $this->post('/register', [])->assertStatus(302);
    $this->post('/register', [])->assertStatus(429);
});

test('el contacto y las subidas tienen tope configurable', function () {
    config(['limits.contact.per_minute' => 1, 'limits.uploads.per_minute' => 1]);

    $user = User::factory()->create(['email_verified_at' => now()]);

    actingAs($user)->patch('/contact', [])->assertStatus(302);
    actingAs($user)->patch('/contact', [])->assertStatus(429);

    $garage = Garage::factory()->create(['user_id' => $user->id]);
    $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id]);

    actingAs($user)->post(route('vehicles.photos.store', $vehicle), [])->assertStatus(302);
    actingAs($user)->post(route('vehicles.photos.store', $vehicle), [])->assertStatus(429);
});

test('por defecto solo se confía en el proxy local', function () {
    expect(config('app.trusted_proxies'))->toBe('127.0.0.1,::1');
});

test('cambiar X-Forwarded-For no reinicia el límite de intentos de entrada', function () {
    $user = User::factory()->create();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);

    for ($intento = 0; $intento < 5; $intento++) {
        $this->withHeader('X-Forwarded-For', '198.51.100.'.$intento)
            ->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
    }

    $this->withHeader('X-Forwarded-For', '198.51.100.99')
        ->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Demasiados intentos');
    $this->assertGuest();
});
