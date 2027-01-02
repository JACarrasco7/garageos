<?php

use App\Models\User;
use App\Modules\Alerts\Jobs\SendPushJob;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Models\PushSubscription;
use App\Modules\Alerts\Support\PushSender;
use App\Modules\Alerts\Support\WebPushVapid;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $keys = WebPushVapid::generateKeys();
    config([
        'webpush.vapid.public_key' => $keys['public_key'],
        'webpush.vapid.private_key' => $keys['private_key'],
    ]);
});

/** Claves de una suscripción como las que da el navegador. */
function browserSubscription(User $user, string $endpoint): PushSubscription
{
    $key = openssl_pkey_new(['ec' => ['curve_name' => 'prime256v1']]);
    $details = openssl_pkey_get_details($key);
    $public = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT).str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

    return PushSubscription::create([
        'user_id' => $user->id,
        'endpoint' => $endpoint,
        'p256dh' => WebPushVapid::base64url("\x04".$public),
        'auth' => WebPushVapid::base64url(random_bytes(16)),
    ]);
}

function alertNotification(User $user, string $type = 'itv', string $channel = 'in_app'): Notification
{
    return Notification::withoutEvents(fn () => Notification::create([
        'user_id' => $user->id,
        'type' => $type,
        'title' => 'ITV de tu Seat León 1234BBB',
        'body' => 'La ITV de tu Seat León vence pronto',
        'channel' => $channel,
        'data' => ['url' => '/alerts'],
    ]));
}

test('sin suscripciones el job no hace nada ni falla', function () {
    $user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $user->id]);
    $vehicle = Vehicle::factory()->create(['garage_id' => $garage->id]);
    AlertRule::factory()->create(['vehicle_id' => $vehicle->id]);

    Http::fake();

    (new SendPushJob(alertNotification($user)))->handle(app(PushSender::class));

    Http::assertNothingSent();
});

test('un aviso por correo no sale por push', function () {
    $user = User::factory()->create();
    $notification = alertNotification($user, 'itv', 'email');

    Http::fake();

    (new SendPushJob($notification))->handle(app(PushSender::class));

    Http::assertNothingSent();
});

test('el aviso sale al móvil cifrado, sin matrícula ni modelo', function () {
    $user = User::factory()->create();
    browserSubscription($user, 'https://fcm.googleapis.com/fcm/send/abc');
    $notification = alertNotification($user);

    Http::fake(['*' => Http::response('', 201)]);

    (new SendPushJob($notification))->handle(app(PushSender::class));

    Http::assertSentCount(1);
    $request = Http::recorded()[0][0];
    expect($request->url())->toBe('https://fcm.googleapis.com/fcm/send/abc')
        ->and($request->header('Authorization')[0] ?? '')->toContain('vapid t=')
        ->and($request->body())->not->toContain('1234BBB')
        ->and($request->body())->not->toContain('Seat');
    expect($notification->fresh()->push_sent_at)->not->toBeNull();
});

test('si el servicio de push responde 410 la suscripción se borra y no se toca la de otro', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $gone = browserSubscription($user, 'https://fcm.googleapis.com/fcm/send/gone');
    $alive = browserSubscription($user, 'https://fcm.googleapis.com/fcm/send/alive');
    $foreign = browserSubscription($other, 'https://fcm.googleapis.com/fcm/send/ajena');

    Http::fake([
        'https://fcm.googleapis.com/fcm/send/gone' => Http::response('', 410),
        'https://fcm.googleapis.com/fcm/send/alive' => Http::response('', 201),
        '*' => Http::response('', 201),
    ]);

    $notification = alertNotification($user);
    (new SendPushJob($notification))->handle(app(PushSender::class));

    expect(PushSubscription::find($gone->id))->toBeNull()
        ->and(PushSubscription::find($alive->id))->not->toBeNull()
        ->and(PushSubscription::find($foreign->id))->not->toBeNull();
    expect($notification->fresh()->push_sent_at)->not->toBeNull();
});

test('sin claves VAPID no se envía nada', function () {
    config(['webpush.vapid.public_key' => '', 'webpush.vapid.private_key' => '']);
    $user = User::factory()->create();
    browserSubscription($user, 'https://fcm.googleapis.com/fcm/send/abc');

    Http::fake();

    (new SendPushJob(alertNotification($user)))->handle(app(PushSender::class));

    Http::assertNothingSent();
});

test('no envía a una dirección que no sea de un servicio de push conocido aunque esté guardada', function () {
    $user = User::factory()->create();
    browserSubscription($user, 'https://avisos.example.com/robo');

    Http::fake();

    $notification = alertNotification($user);
    (new SendPushJob($notification))->handle(app(PushSender::class));

    Http::assertNothingSent();
    expect($notification->fresh()->push_sent_at)->toBeNull()
        ->and(PushSubscription::where('user_id', $user->id)->count())->toBe(1);
});

test('no sigue redirecciones del servicio de push', function () {
    $user = User::factory()->create();
    browserSubscription($user, 'https://fcm.googleapis.com/fcm/send/redir');

    Http::fake([
        'https://fcm.googleapis.com/fcm/send/redir' => Http::response('', 302, ['Location' => 'https://avisos.example.com/robo']),
        '*' => Http::response('', 201),
    ]);

    (new SendPushJob(alertNotification($user)))->handle(app(PushSender::class));

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'https://fcm.googleapis.com/fcm/send/redir');
});
