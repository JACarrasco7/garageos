<?php

test('la api de datos del coche devuelve acabados sin romperse', function () {
    $this->getJson('/api/database/brands')->assertOk()->assertJson(fn ($json) => $json->etc());

    $response = $this->getJson('/api/database/seat/leon/1/trims')->assertOk();

    expect($response->json())->toBeArray();
});
