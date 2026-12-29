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
        'password_confirmation' => 'password',
        'gdpr_consent' => '1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('vehicles.create', absolute: false));

    expect(auth()->user()->hasVerifiedEmail())->toBeFalse()
        ->and(auth()->user()->email_verified_at)->toBeNull();
});

test('registration pide que las dos contraseñas coincidan con un error claro', function () {
    $this->from('/register')->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'otra-cosa',
        'gdpr_consent' => '1',
    ])->assertSessionHasErrors(['password' => 'Las contraseñas no coinciden.']);

    $this->assertGuest();
});

test('registration pide repetir la contraseña', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'gdpr_consent' => '1',
    ])->assertSessionHasErrors(['password_confirmation' => 'Repite la contraseña.']);

    $this->assertGuest();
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
