<?php

test('privacidad y condiciones cargan sin sesión', function () {
    config(['app.controller' => ['name' => 'GarageOS SL', 'email' => 'hola@garageos.test']]);

    $this->get('/privacidad')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Legal/Privacy')
            ->where('controller', ['name' => 'GarageOS SL', 'email' => 'hola@garageos.test']));

    $this->get('/condiciones')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Legal/Terms')
            ->where('controller', ['name' => 'GarageOS SL', 'email' => 'hola@garageos.test']));
});

test('la privacidad oculta IA y Google cuando no hay claves configuradas', function () {
    config([
        'services.deepseek.api_key' => null,
        'services.google_places.api_key' => null,
        'services.mistral.api_key' => null,
    ]);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('invoiceReader', false)
            ->where('googleReviews', false)
            ->where('assistant', false));
});

test('la privacidad muestra IA y Google cuando hay claves configuradas', function () {
    config([
        'services.deepseek.api_key' => 'sk-test',
        'services.google_places.api_key' => 'google-test',
        'services.mistral.api_key' => 'mistral-test',
    ]);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('invoiceReader', true)
            ->where('googleReviews', true)
            ->where('assistant', true));
});
