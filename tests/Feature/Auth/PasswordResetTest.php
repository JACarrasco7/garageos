<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('reset password email is in Spanish', function () {
    $user = User::factory()->create();

    $message = (new ResetPassword('token-de-prueba'))->toMail($user);
    $html = (string) $message->render();

    expect($message->subject)->toBe('Restablece tu contraseña')
        ->and($message->actionText)->toBe('Cambiar contraseña')
        ->and($html)->toContain('¡Hola!')
        ->and($html)->toContain('Cambiar contraseña')
        ->and($html)->toContain('Un saludo,')
        ->and($html)->toContain('Todos los derechos reservados.')
        ->and($html)->not->toContain('Reset your password');
});

test('verify email notification is in Spanish', function () {
    $user = User::factory()->unverified()->create();

    $message = (new VerifyEmail)->toMail($user);
    $html = (string) $message->render();

    expect($message->subject)->toBe('Verifica tu correo electrónico')
        ->and($message->actionText)->toBe('Verificar correo electrónico')
        ->and($html)->toContain('¡Hola!')
        ->and($html)->toContain('Verificar correo electrónico')
        ->and($html)->toContain('Un saludo,')
        ->and($html)->not->toContain('Verify your email address');
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});
