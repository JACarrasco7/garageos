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
        'services.document_ai.openrouter.key' => null,
        'services.google_places.api_key' => null,
        'services.vehicle_lookup.apivehiculo.api_key' => null,
    ]);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('documentReader', false)
            ->where('googleReviews', false)
            ->where('assistant', false)
            ->where('vehicleLookup', false));
});

test('la privacidad muestra IA y Google cuando hay claves configuradas', function () {
    config([
        'services.deepseek.api_key' => 'sk-test',
        'services.google_places.api_key' => 'google-test',
        'services.document_ai.openrouter.key' => 'or-test',
        'services.vehicle_lookup.apivehiculo.api_key' => 'apivehiculo-test',
    ]);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('documentReader', true)
            ->where('googleReviews', true)
            ->where('assistant', true)
            ->where('vehicleLookup', true));
});

test('la privacidad y el alta avisan de la consulta externa por matrícula o bastidor', function () {
    $privacy = file_get_contents(resource_path('js/Pages/Legal/Privacy.vue'));
    $form = file_get_contents(resource_path('js/Components/VehicleForm.vue'));

    expect($privacy)
        ->toContain('«Rellenar datos»')
        ->toContain('servicio externo de datos de vehículos')
        ->and($form)
        ->toContain('Al pulsar «Rellenar datos», la matrícula o el bastidor se envían a un servicio externo de datos de vehículos.');
});
