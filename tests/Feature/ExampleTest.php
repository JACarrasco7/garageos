<?php

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

it('muestra GarageOS como nombre por defecto de la app', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<title inertia>GarageOS</title>', false);
});
