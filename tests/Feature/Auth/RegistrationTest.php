<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'gdpr_consent' => '1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('vehicles.create', absolute: false));
});

test('registration screen links the terms and the privacy policy', function () {
    $this->get('/register')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Auth/Register'));

    $register = file_get_contents(resource_path('js/Pages/Auth/Register.vue'));

    expect($register)
        ->toContain('condiciones de uso')
        ->toContain("route('terms')")
        ->toContain('política de privacidad')
        ->toContain("route('privacy')");
});
