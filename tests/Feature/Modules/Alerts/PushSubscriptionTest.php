<?php

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Models\PushSubscription;
use App\Modules\Alerts\Support\WebPushVapid;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $keys = WebPushVapid::generateKeys();
    $this->vapidPublic = $keys['public_key'];
    config([
        'webpush.vapid.public_key' => $keys['public_key'],
        'webpush.vapid.private_key' => $keys['private_key'],
    ]);
});

function pushPayload(string $endpoint): array
{
    return [
        'endpoint' => $endpoint,
        'content_encoding' => 'aes128gcm',
        'keys' => ['p256dh' => 'clave-del-navegador', 'auth' => 'secreto-del-navegador'],
    ];
}

it('apunta el dispositivo del usuario y varios dispositivos a la vez', function () {
    $user = User::factory()->create();

    actingAs($user)->postJson(route('push.subscribe'), pushPayload('https://fcm.googleapis.com/fcm/send/uno'))
        ->assertOk()
        ->assertJson(['ok' => true]);

    // El mismo endpoint se actualiza en vez de duplicarse; otro endpoint es otro dispositivo.
    actingAs($user)->postJson(route('push.subscribe'), pushPayload('https://fcm.googleapis.com/fcm/send/uno'))->assertOk();
    actingAs($user)->postJson(route('push.subscribe'), pushPayload('https://fcm.googleapis.com/fcm/send/dos'))->assertOk();

    expect(PushSubscription::where('user_id', $user->id)->count())->toBe(2);
});

it('un usuario no puede quitar el dispositivo de otro', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $subscription = PushSubscription::create([
        'user_id' => $owner->id,
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/ajeno',
        'p256dh' => 'clave',
        'auth' => 'secreto',
    ]);

    actingAs($other)->deleteJson(route('push.unsubscribe'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/ajeno'])->assertOk();

    expect(PushSubscription::find($subscription->id))->not->toBeNull();

    actingAs($owner)->deleteJson(route('push.unsubscribe'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/ajeno'])->assertOk();
    expect(PushSubscription::find($subscription->id))->toBeNull();
});

it('rechaza una suscripción sin endpoint o con un endpoint que no es una dirección', function () {
    $user = User::factory()->create();

    actingAs($user)->postJson(route('push.subscribe'), [])->assertStatus(422)->assertJsonValidationErrors('endpoint');
    actingAs($user)->postJson(route('push.subscribe'), ['endpoint' => 'no-es-una-direccion'])->assertStatus(422)->assertJsonValidationErrors('endpoint');
    expect(PushSubscription::count())->toBe(0);
});

it('el interruptor no aparece en el perfil sin claves VAPID', function () {
    config(['webpush.vapid.public_key' => '', 'webpush.vapid.private_key' => '']);
    $user = User::factory()->create();

    actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('push.enabled', false));
});

it('el interruptor aparece en el perfil con claves VAPID y la pública es la pública, nunca la privada', function () {
    $user = User::factory()->create();

    actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('push.enabled', true)
            ->where('push.public_key', $this->vapidPublic)
            ->where('push.devices', 0));
});

it('enviar prueba sin dispositivo apunta un error y no manda nada', function () {
    Http::fake();
    $user = User::factory()->create();

    actingAs($user)->from(route('profile.edit'))->post(route('push.test'))
        ->assertSessionHas('error');

    Http::assertNothingSent();
});

it('enviar prueba manda el aviso al dispositivo del usuario', function () {
    Http::fake(['*' => Http::response('', 201)]);
    $user = User::factory()->create();
    $key = openssl_pkey_new(['ec' => ['curve_name' => 'prime256v1']]);
    $details = openssl_pkey_get_details($key);
    $public = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT).str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

    PushSubscription::create([
        'user_id' => $user->id,
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/prueba',
        'p256dh' => WebPushVapid::base64url("\x04".$public),
        'auth' => WebPushVapid::base64url(random_bytes(16)),
    ]);

    actingAs($user)->from(route('profile.edit'))->post(route('push.test'))
        ->assertSessionHas('success');

    Http::assertSentCount(1);
    expect(Notification::where('user_id', $user->id)->where('type', 'prueba')->exists())->toBeTrue();
});

it('un tercero no ve los dispositivos de otro ni sus avisos de prueba', function () {
    Http::fake();
    $owner = User::factory()->create();
    $other = User::factory()->create();
    PushSubscription::create([
        'user_id' => $owner->id,
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/ajeno',
        'p256dh' => 'clave',
        'auth' => 'secreto',
    ]);

    actingAs($other)->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('push.devices', 0));

    actingAs($other)->from(route('profile.edit'))->post(route('push.test'))
        ->assertSessionHas('error');
    Http::assertNothingSent();
});

it('sin sesión no se puede apuntar ni enviar nada', function () {
    $this->postJson(route('push.subscribe'), pushPayload('https://fcm.googleapis.com/fcm/send/anonimo'))->assertStatus(401);
    $this->post(route('push.test'))->assertRedirect(route('login'));
    expect(PushSubscription::count())->toBe(0);
});

it('rechaza direcciones que no sean https o de un servicio de push conocido', function (string $endpoint) {
    $user = User::factory()->create();

    actingAs($user)->postJson(route('push.subscribe'), pushPayload($endpoint))
        ->assertStatus(422)
        ->assertJsonValidationErrors('endpoint');

    expect(PushSubscription::count())->toBe(0);
})->with([
    'http en vez de https' => 'http://fcm.googleapis.com/fcm/send/uno',
    'host ajeno' => 'https://avisos.example.com/uno',
    'host que solo empieza por el bueno' => 'https://fcm.googleapis.com.evil.example/uno',
    'subdominio falso' => 'https://gfcm.googleapis.com/uno',
    'usuario en la direccion' => 'https://jose@fcm.googleapis.com/fcm/send/uno',
    'puerto raro' => 'https://fcm.googleapis.com:8443/fcm/send/uno',
    'ip interna' => 'https://127.0.0.1/push',
]);

it('acepta las direcciones de los servicios de push conocidos', function (string $endpoint) {
    $user = User::factory()->create();

    actingAs($user)->postJson(route('push.subscribe'), pushPayload($endpoint))->assertOk();
    expect(PushSubscription::where('user_id', $user->id)->count())->toBe(1);
})->with([
    'fcm' => 'https://fcm.googleapis.com/fcm/send/abc',
    'mozilla' => 'https://updates.push.services.mozilla.com/wpush/v2/abc',
    'windows' => 'https://wns2-par02p.notify.windows.com/w/?token=abc',
    'apple' => 'https://web.push.apple.com/abc',
    'apple subdominio' => 'https://1.push.apple.com/abc',
]);

it('al cerrar sesion se borra la suscripcion de este dispositivo y no las demas', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $thisDevice = PushSubscription::create([
        'user_id' => $user->id, 'endpoint' => 'https://fcm.googleapis.com/fcm/send/este', 'p256dh' => 'clave', 'auth' => 'secreto',
    ]);
    $anotherDevice = PushSubscription::create([
        'user_id' => $user->id, 'endpoint' => 'https://fcm.googleapis.com/fcm/send/otro', 'p256dh' => 'clave', 'auth' => 'secreto',
    ]);
    $foreign = PushSubscription::create([
        'user_id' => $other->id, 'endpoint' => 'https://fcm.googleapis.com/fcm/send/ajeno', 'p256dh' => 'clave', 'auth' => 'secreto',
    ]);

    actingAs($user)->post(route('logout'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/este'])
        ->assertRedirect('/');

    expect(PushSubscription::find($thisDevice->id))->toBeNull()
        ->and(PushSubscription::find($anotherDevice->id))->not->toBeNull()
        ->and(PushSubscription::find($foreign->id))->not->toBeNull();
});

it('al cerrar sesion sin decir cual es el dispositivo no se borra ninguna suscripcion', function () {
    $user = User::factory()->create();
    $subscription = PushSubscription::create([
        'user_id' => $user->id, 'endpoint' => 'https://fcm.googleapis.com/fcm/send/este', 'p256dh' => 'clave', 'auth' => 'secreto',
    ]);

    actingAs($user)->post(route('logout'))->assertRedirect('/');

    expect(PushSubscription::find($subscription->id))->not->toBeNull();
});
