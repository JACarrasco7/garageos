<?php

use App\Models\User;
use App\Modules\Maintenance\Models\Workshop;

$datos = fn (array $extra = []) => array_merge([
    'name' => 'Talleres Sur', 'address' => 'Calle Mayor 1', 'city' => 'Lepe', 'phone' => '600000000',
], $extra);

test('el taller marca su sitio y sale en el mapa del directorio', function () use ($datos) {
    $owner = User::factory()->create();

    $this->actingAs($owner)->post(route('workshops.save'), $datos(['lat' => 37.254, 'lng' => -7.204]))->assertSessionHasNoErrors();
    Workshop::firstWhere('user_id', $owner->id)->update(['is_verified' => true]);

    $this->get(route('workshops.public'))->assertInertia(fn ($page) => $page->has('places', 1)->where('places.0.lat', 37.254));
});

test('afinar el punto no obliga a verificar otra vez, moverlo lejos sí', function () use ($datos) {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('workshops.save'), $datos(['lat' => 37.254, 'lng' => -7.204]));
    $workshop = Workshop::firstWhere('user_id', $owner->id);
    $workshop->update(['is_verified' => true]);

    $this->post(route('workshops.save'), $datos(['lat' => 37.2545, 'lng' => -7.204]));
    expect($workshop->refresh()->is_verified)->toBeTrue();

    $this->post(route('workshops.save'), $datos(['lat' => 40.4, 'lng' => -3.7]));
    expect($workshop->refresh()->is_verified)->toBeFalse();
});

test('el punto va completo y dentro del mundo', function () use ($datos) {
    $this->actingAs(User::factory()->create())->post(route('workshops.save'), $datos(['lat' => 200]))
        ->assertSessionHasErrors(['lat', 'lng']);
});
