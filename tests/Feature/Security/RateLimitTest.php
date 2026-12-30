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
