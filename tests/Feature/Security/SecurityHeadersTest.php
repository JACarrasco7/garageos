<?php

test('permite la ubicación en el propio sitio y mantiene bloqueados cámara y micrófono', function () {
    $response = $this->get('/login');

    $response->assertOk();
    expect($response->headers->get('Permissions-Policy'))
        ->toBe('camera=(), geolocation=(self), microphone=()');
});

test('envía HSTS solo en peticiones HTTPS fuera de local', function () {
    $https = $this->get('https://localhost/login');
    expect($https->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000');

    $http = $this->get('http://localhost/login');
    expect($http->headers->has('Strict-Transport-Security'))->toBeFalse();
});

test('no envía HSTS en HTTPS cuando el entorno es local', function () {
    $originalEnvironment = $this->app['env'];
    $this->app['env'] = 'local';

    try {
        $response = $this->get('https://localhost/login');
    } finally {
        $this->app['env'] = $originalEnvironment;
    }

    expect($response->headers->has('Strict-Transport-Security'))->toBeFalse();
});
