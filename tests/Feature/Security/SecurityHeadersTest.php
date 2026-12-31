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

test('la CSP de producción no permite http, ni objetos, y solo los dominios de imagen usados', function () {
    $originalEnvironment = $this->app['env'];
    $this->app['env'] = 'production';

    try {
        $response = $this->get('https://localhost/login');
    } finally {
        $this->app['env'] = $originalEnvironment;
    }

    $csp = (string) $response->headers->get('Content-Security-Policy');

    expect($csp)->toContain("object-src 'none'")
        ->toContain("base-uri 'self'")
        ->toContain("form-action 'self'")
        ->toContain('https://tile.openstreetmap.org')
        ->not->toContain('http:')
        ->not->toContain('img-src *');
});

test('Sentry no envía datos personales y muestrea poco por defecto', function () {
    expect(config('sentry.send_default_pii'))->toBeFalse()
        ->and(config('sentry.traces_sample_rate'))->toBeLessThanOrEqual(0.1);
});

test('detrás del proxy HTTPS se reconoce la petición como segura y se envía HSTS', function () {
    $response = $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('http://localhost/login');

    expect($response->headers->get('Strict-Transport-Security'))->toContain('max-age=31536000');
});

test('no se lee env() fuera de config en los servicios revisados', function () {
    expect(file_get_contents(app_path('Modules/Vehicle/Services/CarDataService.php')))->not->toContain('env(')
        ->and(file_get_contents(app_path('Modules/Billing/Providers/BillingServiceProvider.php')))->not->toContain('env(');
});
