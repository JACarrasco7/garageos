<?php

use App\Models\User;
use App\Modules\Identity\Services\TwoFactorService;
use App\Modules\Identity\Support\Totp;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\post;
use function Pest\Laravel\travelTo;

function enableTwoFactor(User $user): array
{
    actingAs($user)->post(route('two-factor.begin'), ['password' => 'password'])->assertSessionHasNoErrors();
    $secret = $user->fresh()->two_factor_secret;
    $codes = app(TwoFactorService::class)->confirm($user->fresh(), Totp::code($secret));

    return [$secret, $codes];
}

it('activar pide la contraseña y no deja activar con una incorrecta', function () {
    $user = User::factory()->create();

    actingAs($user)->post(route('two-factor.begin'), ['password' => 'otra'])
        ->assertSessionHasErrors('password');

    expect($user->fresh()->two_factor_secret)->toBeNull();
});

it('activa el segundo paso con un código válido, guarda el secreto cifrado y los códigos con hash', function () {
    $user = User::factory()->create();

    actingAs($user)->post(route('two-factor.begin'), ['password' => 'password'])->assertSessionHasNoErrors();
    $secret = $user->fresh()->two_factor_secret;
    expect($secret)->not->toBeNull();

    // El secreto en la base de datos no está en claro.
    $raw = DB::table('users')->where('id', $user->id)->value('two_factor_secret');
    expect($raw)->not->toContain($secret)
        ->and(json_decode('"'.$raw.'"'))->not->toBe($secret);

    actingAs($user)->post(route('two-factor.confirm'), ['code' => Totp::code($secret)])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('recoveryCodes');

    $fresh = $user->fresh();
    expect($fresh->hasTwoFactor())->toBeTrue()
        ->and($fresh->two_factor_recovery_codes)->toHaveCount(8);

    foreach ($fresh->two_factor_recovery_codes as $hash) {
        expect(strlen($hash))->toBeGreaterThan(20)
            ->and($hash)->not->toMatch('/^[0-9A-F]{10}$/');
    }
});

it('un código incorrecto no activa el segundo paso', function () {
    $user = User::factory()->create();
    actingAs($user)->post(route('two-factor.begin'), ['password' => 'password']);

    actingAs($user)->post(route('two-factor.confirm'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    expect($user->fresh()->hasTwoFactor())->toBeFalse();
});

it('al entrar con segundo paso no deja pasar sin el código', function () {
    $user = User::factory()->create();
    [$secret] = enableTwoFactor($user);

    auth()->logout();
    post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.challenge'));
    assertGuest();

    post(route('two-factor.challenge'), ['code' => '000000'])->assertSessionHasErrors('code');
    assertGuest();

    // El código usado para activar ya no vale: se usa el de un tramo (30 s) posterior.
    travelTo(now()->addSeconds(31));
    post(route('two-factor.challenge'), ['code' => Totp::code($secret)])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user->fresh());
});

it('un código de la app ya usado no vale otra vez', function () {
    $user = User::factory()->create();
    [$secret] = enableTwoFactor($user);
    $firstCode = Totp::code($secret);

    travelTo(now()->addSeconds(31));
    $code = Totp::code($secret);
    expect($code)->not->toBe($firstCode);

    auth()->logout();
    post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
    post(route('two-factor.challenge'), ['code' => $code])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user->fresh());

    // Sale y vuelve a intentar con el mismo código dentro del margen de reloj: no vale.
    auth()->logout();
    travelTo(now()->addSeconds(5));
    post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
    post(route('two-factor.challenge'), ['code' => $code])->assertSessionHasErrors('code');
    assertGuest();

    // En el tramo siguiente, con el código nuevo, sí entra.
    travelTo(now()->addSeconds(31));
    post(route('two-factor.challenge'), ['code' => Totp::code($secret, now()->timestamp)])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user->fresh());
});

it('la espera del segundo paso caduca a los 10 minutos', function () {
    $user = User::factory()->create();
    [$secret] = enableTwoFactor($user);

    auth()->logout();
    post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));

    travelTo(now()->addMinutes(11));

    post(route('two-factor.challenge'), ['code' => Totp::code($secret)])
        ->assertRedirect(route('login'));
    assertGuest();
});

it('la espera del segundo paso sigue valiendo dentro de los 10 minutos', function () {
    $user = User::factory()->create();
    [$secret] = enableTwoFactor($user);

    auth()->logout();
    post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));

    travelTo(now()->addMinutes(5));

    post(route('two-factor.challenge'), ['code' => Totp::code($secret)])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user->fresh());
});

it('si cambia la contraseña, la espera del segundo paso deja de valer', function () {
    $user = User::factory()->create();
    [$secret] = enableTwoFactor($user);

    auth()->logout();
    post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));

    $user->fresh()->forceFill(['password' => 'nueva-contrasena'])->save();

    post(route('two-factor.challenge'), ['code' => Totp::code($secret)])
        ->assertRedirect(route('login'));
    assertGuest();
});

it('con segundo paso no se inicia sesión al escribir la contraseña ni se rota el recordarme ni salta el evento de entrada', function () {
    $user = User::factory()->create(['remember_token' => 'token-original']);
    enableTwoFactor($user);
    auth()->logout();
    $token = $user->fresh()->remember_token;

    Event::fake([Login::class]);

    post(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => true])
        ->assertRedirect(route('two-factor.challenge'));

    assertGuest();
    expect($user->fresh()->remember_token)->toBe($token)
        ->and($token)->not->toBeNull();
    Event::assertNotDispatched(Login::class);
});

it('con segundo paso, una contraseña incorrecta no abre la pantalla del código', function () {
    $user = User::factory()->create();
    enableTwoFactor($user);
    auth()->logout();

    post(route('login'), ['email' => $user->email, 'password' => 'otra'])
        ->assertSessionHasErrors('email');

    post(route('two-factor.challenge'), ['code' => '000000'])->assertRedirect(route('login'));
    assertGuest();
});

it('un código de recuperación sirve una sola vez', function () {
    $user = User::factory()->create();
    [$secret, $codes] = enableTwoFactor($user);
    auth()->logout();

    $code = $codes[0];

    post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
    post(route('two-factor.challenge'), ['code' => $code])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user->fresh());
    expect($user->fresh()->two_factor_recovery_codes)->toHaveCount(7);

    auth()->logout();
    post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
    post(route('two-factor.challenge'), ['code' => $code])->assertSessionHasErrors('code');
    assertGuest();
});

it('bloquea después de 5 intentos fallidos aunque el código sea bueno', function () {
    $user = User::factory()->create();
    [$secret] = enableTwoFactor($user);
    auth()->logout();
    post(route('login'), ['email' => $user->email, 'password' => 'password']);

    for ($i = 0; $i < 5; $i++) {
        post(route('two-factor.challenge'), ['code' => '000000'])->assertSessionHasErrors('code');
    }

    post(route('two-factor.challenge'), ['code' => Totp::code($secret)])
        ->assertSessionHasErrors('code');
    assertGuest();
    expect(session('errors')->first('code'))->toContain('Demasiados intentos');
});

it('quitar el segundo paso exige la contraseña', function () {
    $user = User::factory()->create();
    enableTwoFactor($user);

    actingAs($user->fresh())->delete(route('two-factor.destroy'), ['password' => 'otra'])
        ->assertSessionHasErrors('password');
    expect($user->fresh()->hasTwoFactor())->toBeTrue();

    actingAs($user->fresh())->delete(route('two-factor.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();
    expect($user->fresh()->hasTwoFactor())->toBeFalse()
        ->and($user->fresh()->two_factor_secret)->toBeNull();
});

it('el comando de recuperación quita el segundo paso por correo', function () {
    $user = User::factory()->create();
    enableTwoFactor($user);

    $this->artisan('two-factor:quitar', ['email' => $user->email])
        ->expectsOutputToContain('Segundo paso quitado')
        ->assertSuccessful();

    expect($user->fresh()->hasTwoFactor())->toBeFalse();

    $this->artisan('two-factor:quitar', ['email' => 'nadie@example.com'])
        ->expectsOutputToContain('No existe')
        ->assertFailed();
});

it('la pantalla del segundo paso enseña el QR y la clave solo a su dueño', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    actingAs($user)->post(route('two-factor.begin'), ['password' => 'password']);
    $secret = $user->fresh()->two_factor_secret;

    actingAs($user)->get(route('two-factor.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('pending', true)
            ->where('secret', $secret)
            ->where('qr', fn ($qr) => str_starts_with($qr, 'data:image/svg+xml;base64,')));

    actingAs($other)->get(route('two-factor.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('pending', false)->where('secret', null)->where('qr', null));
});

it('el aviso de recomendado sale para superadmin y moderadores, no para un usuario normal', function () {
    $normal = User::factory()->create();
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    actingAs($normal)->get(route('two-factor.show'))
        ->assertInertia(fn ($page) => $page->where('recommended', false));

    actingAs($admin)->get(route('two-factor.show'))
        ->assertInertia(fn ($page) => $page->where('recommended', true));
});
