<?php

test('an unknown address shows the Spanish 404 page with a link home', function () {
    $response = $this->get('/forum');

    $response->assertNotFound()
        ->assertSee('Página no encontrada')
        ->assertSee('Volver al inicio')
        ->assertSee('href="'.url('/').'"', false)
        ->assertDontSee('Not Found')
        ->assertDontSee('/forum');
});

test('the 404 answered to JSON requests does not change', function () {
    $this->getJson('/forum')
        ->assertNotFound()
        ->assertHeader('content-type', 'application/json')
        ->assertJsonPath('message', 'The route forum could not be found.')
        ->assertDontSee('Página no encontrada');
});
