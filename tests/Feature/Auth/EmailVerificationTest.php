<?php

use App\Models\User;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\MailDelivery;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('la pantalla y el correo de verificación están en español', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get('/verify-email')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Auth/VerifyEmail'));

    $screen = file_get_contents(resource_path('js/Pages/Auth/VerifyEmail.vue'));
    expect($screen)->toContain('Verifica tu correo electrónico')
        ->toContain('Reenviar correo de verificación')
        ->toContain('Cerrar sesión')
        ->toContain('Eliminar mi cuenta');

    $mail = (new VerifyEmail)->toMail($user);
    expect($mail->subject)->toBe('Verifica tu correo electrónico')
        ->and(implode(' ', $mail->introLines))->toContain('Pulsa el botón de abajo para verificar tu correo electrónico.');
});

test('los usuarios que ya existían siguen verificados', function () {
    $user = User::factory()->create();

    expect($user->hasVerifiedEmail())->toBeTrue();
    $this->actingAs($user)->get('/vehicles')->assertOk();
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    // Sin coches todavía: lo siguiente es añadir el primero.
    $response->assertRedirect(route('vehicles.create', absolute: false));
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('sin verificar no se entra en ninguna pantalla privada', function () {
    $user = User::factory()->unverified()->create();

    foreach (['/vehicles', '/vehicles/create', '/profile', '/comunidad', '/maintenance', '/documents', '/marketplace', '/trips/routes', '/my-data', '/alerts'] as $path) {
        $this->actingAs($user)->get($path)->assertRedirect(route('verification.notice'));
    }

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('sin verificar no se puede publicar en el foro, el club, las salidas ni los anuncios', function () {
    $user = User::factory()->unverified()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create();
    $other = User::factory()->create();
    $topic = ForumTopic::create([
        'user_id' => $other->id,
        'category' => 'general',
        'title' => 'Tema de otro',
        'body' => 'Texto',
        'last_activity_at' => now(),
    ]);

    $requests = [
        ['post', route('community.store'), ['category' => 'general', 'title' => 'Sin verificar', 'body' => 'No deberÃ­a salir']],
        ['post', route('community.reports.store'), ['type' => 'topic', 'id' => $topic->id, 'reason' => 'Spam']],
        ['put', route('club.save', $vehicle), ['body' => 'Mi coche']],
        ['post', route('trips.routes.store'), ['title' => 'Ruta', 'region' => 'Huelva', 'points' => [[37.8, -6.5], [37.9, -6.6]]]],
        ['post', route('marketplace.store-listing'), ['title' => 'Vendo coche']],
    ];

    foreach ($requests as [$method, $url, $data]) {
        $this->actingAs($user)->{$method}($url, $data)->assertRedirect(route('verification.notice'));
    }

    expect(ForumTopic::where('title', 'Sin verificar')->exists())->toBeFalse()
        ->and($topic->reports()->count())->toBe(0);
});

test('sin verificar se puede verificar, reenviar, cerrar sesión y borrar la cuenta', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get('/verify-email')->assertOk();

    Notification::fake();
    $this->actingAs($user)->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->post('/logout');
    $this->assertGuest();

    $this->actingAs($user)->delete(route('account.delete'), ['current_password' => 'password'])->assertRedirect('/');
    $this->assertGuest();
    expect(User::find($user->id))->toBeNull();
});

test('el enlace para verificar en local solo sale si el entorno es local y el correo va al log', function () {
    $user = User::factory()->unverified()->create();

    $this->app->detectEnvironment(fn () => 'local');
    config(['mail.default' => 'array']);

    $this->actingAs($user)->get('/verify-email')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Auth/VerifyEmail')->where('localVerifyUrl', null));

    config(['mail.default' => 'log']);

    $this->actingAs($user)->get('/verify-email')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('localVerifyUrl', fn ($url) => is_string($url)
            && str_contains($url, 'verify-email/'.$user->id.'/'.sha1($user->email))
            && str_contains($url, 'signature=')));
});

test('fuera de local el enlace de verificación nunca sale del servidor', function () {
    $user = User::factory()->unverified()->create();

    $this->app->detectEnvironment(fn () => 'production');
    config(['mail.default' => 'log']);

    $this->actingAs($user)->get('/verify-email')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('localVerifyUrl', null))
        ->assertDontSee('signature=');
});

test('verificar respeta el destino que se quería abrir, también invitaciones y traspasos', function () {
    $user = User::factory()->unverified()->create();
    $invitationUrl = url('/invitations/invitacion-de-prueba');

    $this->actingAs($user)->get($invitationUrl)->assertRedirect(route('verification.notice'));

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->get($verificationUrl)->assertRedirect($invitationUrl);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('cambiar el correo en el perfil obliga a verificar otra vez y manda el correo nuevo', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/profile', [
        'name' => $user->name,
        'email' => 'nuevo@example.com',
        'current_password' => 'password',
    ])->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->email)->toBe('nuevo@example.com')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmail::class);

    $this->actingAs($user)->get('/vehicles')->assertRedirect(route('verification.notice'));
});

test('la pantalla de verificar ofrece cambiar el correo', function () {
    $screen = file_get_contents(resource_path('js/Pages/Auth/VerifyEmail.vue'));

    expect($screen)->toContain('Cambiar el correo');
});

test('reenviar la verificación no rompe si falla el correo', function () {
    $user = User::factory()->unverified()->create();

    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caído'));

    $this->actingAs($user)->post(route('verification.send'))
        ->assertRedirect()
        ->assertSessionHas('status', MailDelivery::FAILURE_MESSAGE);
});

test('cambiar el correo sin verificar no rompe si falla el correo', function () {
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caído'));

    $user = User::factory()->unverified()->create(['email' => 'mal-escrito@example.com']);

    $this->actingAs($user)->post(route('verification.change-email'), [
        'email' => 'bien.escrito@example.com',
        'current_password' => 'password',
    ])->assertRedirect()
        ->assertSessionHas('status', MailDelivery::FAILURE_MESSAGE);

    expect($user->fresh()->email)->toBe('bien.escrito@example.com');
});

test('un usuario sin verificar puede corregir su correo con su contraseña y recibe el enlace nuevo', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create(['email' => 'mal-escrito@example.com']);

    $this->actingAs($user)->post(route('verification.change-email'), [
        'email' => 'bien.escrito@example.com',
        'current_password' => 'password',
    ])->assertRedirect()
        ->assertSessionHas('status', 'verification-email-changed');

    $user->refresh();

    expect($user->email)->toBe('bien.escrito@example.com')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmail::class);

    $this->actingAs($user)->get('/vehicles')->assertRedirect(route('verification.notice'));
});

test('cambiar el correo sin verificar valida formato, unicidad y contraseña', function () {
    Notification::fake();
    $otro = User::factory()->create(['email' => 'ocupado@example.com']);
    $user = User::factory()->unverified()->create(['email' => 'original@example.com']);

    $this->actingAs($user)->post(route('verification.change-email'), [
        'email' => 'no-es-un-correo',
        'current_password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->actingAs($user)->post(route('verification.change-email'), [
        'email' => $otro->email,
        'current_password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->actingAs($user)->post(route('verification.change-email'), [
        'email' => 'nuevo@example.com',
        'current_password' => 'incorrecta',
    ])->assertSessionHasErrors('current_password');

    expect($user->fresh()->email)->toBe('original@example.com');
    Notification::assertNothingSent();
});

test('un usuario ya verificado no puede cambiar el correo desde verificar', function () {
    $user = User::factory()->create(['email' => 'verificado@example.com']);

    $this->actingAs($user)->post(route('verification.change-email'), [
        'email' => 'otro@example.com',
        'current_password' => 'password',
    ])->assertForbidden();

    expect($user->fresh()->email)->toBe('verificado@example.com');
});

test('cambiar el correo sin verificar tiene límite de intentos', function () {
    $user = User::factory()->unverified()->create();

    for ($i = 0; $i < 6; $i++) {
        $this->actingAs($user)->post(route('verification.change-email'), [
            'email' => 'nuevo@example.com',
            'current_password' => 'incorrecta',
        ])->assertStatus(302);
    }

    $this->actingAs($user)->post(route('verification.change-email'), [
        'email' => 'nuevo@example.com',
        'current_password' => 'password',
    ])->assertStatus(429);

    expect($user->fresh()->email)->not->toBe('nuevo@example.com');
});
