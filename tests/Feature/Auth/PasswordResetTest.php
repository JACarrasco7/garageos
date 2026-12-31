<?php

use App\Models\User;
use App\Support\MailDelivery;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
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

test('recuperar la contraseña no rompe si falla el correo', function () {
    $user = User::factory()->create();

    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caído'));

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect()
        ->assertSessionHas('status', MailDelivery::FAILURE_MESSAGE);
});

test('pedir recuperar la contraseña con un correo sin cuenta no revela que no existe', function () {
    Notification::fake();

    $user = User::factory()->create();

    $existente = $this->post('/forgot-password', ['email' => $user->email]);
    $inexistente = $this->post('/forgot-password', ['email' => 'no-existe@example.com']);

    $existente->assertSessionHasNoErrors()->assertSessionHas('status', __('passwords.sent'));
    $inexistente->assertSessionHasNoErrors()->assertSessionHas('status', __('passwords.sent'));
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

test('recuperar la contraseña cierra todas las sesiones e invalida el recordarme', function () {
    Notification::fake();
    config()->set('session.driver', 'database');

    $user = User::factory()->create();
    $user->forceFill(['remember_token' => 'token-viejo'])->save();
    $otherUser = User::factory()->create();

    DB::table('sessions')->insert([
        ['id' => 'sesion-abierta-1', 'user_id' => $user->id, 'ip_address' => '10.0.0.1', 'user_agent' => 'navegador', 'payload' => '', 'last_activity' => time()],
        ['id' => 'sesion-abierta-2', 'user_id' => $user->id, 'ip_address' => '10.0.0.2', 'user_agent' => 'movil', 'payload' => '', 'last_activity' => time()],
        ['id' => 'sesion-ajena', 'user_id' => $otherUser->id, 'ip_address' => '10.0.0.3', 'user_agent' => 'ajeno', 'payload' => '', 'last_activity' => time()],
    ]);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'nueva-password',
            'password_confirmation' => 'nueva-password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('id', 'sesion-ajena')->exists())->toBeTrue()
        ->and($user->fresh()->remember_token)->not->toBe('token-viejo')
        ->and(Hash::check('nueva-password', $user->fresh()->password))->toBeTrue();
});

test('recuperar la contraseña no falla si las sesiones no se guardan en base de datos', function () {
    Notification::fake();
    config()->set('session.driver', 'array');

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'nueva-password',
            'password_confirmation' => 'nueva-password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });

    expect(Hash::check('nueva-password', $user->fresh()->password))->toBeTrue();
});
