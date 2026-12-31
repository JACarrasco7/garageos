<?php

use App\Models\User;
use App\Support\MailDelivery;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Role;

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
        ->and(auth()->user()->email_verified_at)->toBeNull()
        ->and(auth()->user()->hasRole('user'))->toBeTrue();
});

test('registro funciona con una base recién migrada sin sembrar roles', function () {
    $response = $this->post('/register', [
        'name' => 'Sin Sembrar',
        'email' => 'sin-sembrar@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'gdpr_consent' => '1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('vehicles.create', absolute: false));

    expect(User::where('email', 'sin-sembrar@example.com')->first()->hasRole('user'))->toBeTrue();
});

test('si falla el correo de verificación la cuenta queda creada y autenticada', function () {
    Event::listen(Registered::class, function () {
        throw new RuntimeException('SMTP caído');
    });

    $response = $this->post('/register', [
        'name' => 'Correo Caído',
        'email' => 'correo-caido@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'gdpr_consent' => '1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('vehicles.create', absolute: false))
        ->assertSessionHas('error', MailDelivery::FAILURE_MESSAGE);

    $user = User::where('email', 'correo-caido@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->hasRole('user'))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeFalse();
});

test('si falla el rol no queda un usuario a medias', function () {
    Role::where('name', 'user')->delete();
    $this->withoutExceptionHandling();

    expect(fn () => $this->post('/register', [
        'name' => 'A Medias',
        'email' => 'a-medias@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'gdpr_consent' => '1',
    ]))->toThrow(RoleDoesNotExist::class);

    $this->assertGuest();
    expect(User::where('email', 'a-medias@example.com')->exists())->toBeFalse();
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
