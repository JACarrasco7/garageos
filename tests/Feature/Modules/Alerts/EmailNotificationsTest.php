<?php

use App\Mail\NewMessageMail;
use App\Mail\QuoteAnsweredMail;
use App\Mail\VehicleAlertMail;
use App\Mail\VehicleInviteMail;
use App\Models\User;
use App\Modules\Alerts\Jobs\EvaluateAlertsJob;
use App\Modules\Alerts\Jobs\SendAlertJob;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\EmailFailures;
use App\Support\EmailUnsubscribe;
use App\Support\MailDelivery;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    travelTo('2026-06-15 10:00');
    $this->user = User::factory()->create(['name' => 'Ana Prueba']);
});

function unsubscribeLinkFrom(string $html): string
{
    preg_match('/https?:\/\/[^"\s\)]+correo\/baja\/\d+\/(?:itv|seguro|mensaje|presupuesto|invitacion)\?signature=[a-z0-9]+/i', html_entity_decode($html), $matches);

    return $matches[0] ?? '';
}

test('en Configuración se elige tipo a tipo qué correos recibir y se guarda', function () {
    actingAs($this->user)->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('emailPreferences', [
            'itv' => true, 'seguro' => true, 'mensaje' => true, 'presupuesto' => true, 'invitacion' => true,
        ]));

    actingAs($this->user)->patch(route('profile.emails'), [
        'itv' => true, 'seguro' => false, 'mensaje' => true, 'presupuesto' => false, 'invitacion' => true,
    ])->assertSessionHasNoErrors();

    expect($this->user->fresh()->wantsEmail('itv'))->toBeTrue()
        ->and($this->user->fresh()->wantsEmail('seguro'))->toBeFalse()
        ->and($this->user->fresh()->wantsEmail('presupuesto'))->toBeFalse();

    $this->patch(route('profile.emails'), ['itv' => 'sí'])->assertSessionHasErrors('itv');

    $other = User::factory()->create();
    expect($other->fresh()->wantsEmail('seguro'))->toBeTrue();
});

test('el aviso de ITV llega por correo una sola vez y trae enlace para darse de baja', function () {
    Mail::fake();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['is_active' => true, 'current_km' => 50000]);
    AlertRule::create([
        'vehicle_id' => $vehicle->id, 'type' => 'itv', 'trigger_date' => '2026-06-25',
        'advance_days' => 30, 'is_active' => true,
    ]);

    (new EvaluateAlertsJob)->handle();

    $aviso = Notification::sole();
    (new SendAlertJob($aviso))->handle();
    (new SendAlertJob($aviso->fresh()))->handle();

    Mail::assertSent(VehicleAlertMail::class, 1);
    expect($aviso->fresh()->sent_at)->not->toBeNull();

    $html = (new VehicleAlertMail($aviso->fresh()))->render();
    $link = unsubscribeLinkFrom($html);

    expect($link)->toContain('/correo/baja/'.$this->user->id.'/itv');

    $this->get($link)->assertOk();
    expect($this->user->fresh()->wantsEmail('itv'))->toBeTrue();

    $this->post(EmailUnsubscribe::confirmUrl($this->user, 'itv'))->assertRedirect();
    expect($this->user->fresh()->wantsEmail('itv'))->toBeFalse();
});

test('abrir el enlace de baja del correo no da de baja: solo el botón (POST firmado) cambia la preferencia', function () {
    $link = EmailUnsubscribe::url($this->user, 'seguro');
    $confirm = EmailUnsubscribe::confirmUrl($this->user, 'seguro');

    $this->get($link)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Email/Unsubscribed')
            ->where('label', 'el seguro')
            ->where('done', false)
            ->where('confirmUrl', $confirm));

    expect($this->user->fresh()->wantsEmail('seguro'))->toBeTrue();

    // Sin firma, con la firma del enlace GET o con otro tipo no cambia nada.
    $this->post(route('email.unsubscribe.confirm', ['user' => $this->user->id, 'type' => 'seguro']))->assertForbidden();
    $this->post($link)->assertStatus(405);
    $this->post(str_replace('/seguro/confirmar?', '/itv/confirmar?', $confirm))->assertForbidden();
    $this->post(route('email.unsubscribe.confirm', ['user' => $this->user->id, 'type' => 'inventado']).'?signature=malo')->assertForbidden();

    expect($this->user->fresh()->wantsEmail('seguro'))->toBeTrue()
        ->and($this->user->fresh()->wantsEmail('itv'))->toBeTrue();

    $this->post($confirm)->assertRedirect($link);
    expect($this->user->fresh()->wantsEmail('seguro'))->toBeFalse();

    $this->get($link)
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('done', true));
});

test('si el usuario apaga el correo de ITV no sale correo pero sí el aviso en la app', function () {
    Mail::fake();
    $this->user->setEmailPreference('itv', false);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['is_active' => true, 'current_km' => 50000]);
    AlertRule::create([
        'vehicle_id' => $vehicle->id, 'type' => 'itv', 'trigger_date' => '2026-06-25',
        'advance_days' => 30, 'is_active' => true,
    ]);

    (new EvaluateAlertsJob)->handle();

    expect(Notification::sole()->channel)->toBe('in_app');
    Mail::assertNothingSent();
});

test('el aviso del seguro respeta su propio interruptor de correo', function () {
    Mail::fake();
    $this->user->setEmailPreference('seguro', false);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create(['is_active' => true, 'current_km' => 50000]);
    AlertRule::create([
        'vehicle_id' => $vehicle->id, 'type' => 'seguro', 'trigger_date' => '2026-06-25',
        'advance_days' => 30, 'is_active' => true,
    ]);

    (new EvaluateAlertsJob)->handle();
    Mail::assertNothingSent();

    $this->user->setEmailPreference('seguro', true);
    Notification::query()->delete();
    AlertRule::where('type', 'seguro')->update(['last_triggered' => null]);

    (new EvaluateAlertsJob)->handle();
    Mail::assertSent(VehicleAlertMail::class, 1);
});

test('un enlace de baja manipulado no vale y no toca las preferencias', function () {
    $url = EmailUnsubscribe::url($this->user, 'seguro');
    $tampered = str_replace('/seguro?', '/itv?', $url);

    $this->get($tampered)->assertForbidden();
    $this->get(route('email.unsubscribe', ['user' => $this->user->id, 'type' => 'inventado']).'?signature=malo')->assertForbidden();

    expect($this->user->fresh()->wantsEmail('seguro'))->toBeTrue()
        ->and($this->user->fresh()->wantsEmail('itv'))->toBeTrue();
});

test('al escribir un mensaje se avisa en la app y por correo, sin duplicados', function () {
    Mail::fake();
    $sender = User::factory()->create(['name' => 'Luis Vendedor']);
    $conversation = Conversation::create([
        'buyer_id' => $this->user->id, 'seller_id' => $sender->id, 'subject' => 'Coche', 'status' => 'active',
    ]);

    actingAs($sender)->post(route('messaging.reply', $conversation), ['message' => '¿Te interesa?'])
        ->assertSessionHasNoErrors();

    expect(Notification::where('user_id', $this->user->id)->where('type', 'mensaje')->count())->toBe(1);
    Mail::assertSent(NewMessageMail::class, fn (NewMessageMail $mail) => $mail->hasTo($this->user->email));

    $message = Message::sole();
    $html = (new NewMessageMail($this->user, $message->load('sender')))->render();
    expect($html)->toContain('Luis')->toContain('/correo/baja/'.$this->user->id.'/mensaje');
});

test('si el usuario no quiere correos de mensajes no se envía nada pero el mensaje se guarda', function () {
    Mail::fake();
    $this->user->setEmailPreference('mensaje', false);
    $sender = User::factory()->create();
    $conversation = Conversation::create([
        'buyer_id' => $this->user->id, 'seller_id' => $sender->id, 'subject' => 'Coche', 'status' => 'active',
    ]);

    actingAs($sender)->post(route('messaging.reply', $conversation), ['message' => 'Hola'])
        ->assertSessionHasNoErrors();

    expect(Message::count())->toBe(1);
    Mail::assertNothingSent();
});

test('si el correo falla, el mensaje se guarda igual y queda el error registrado', function () {
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caido para ana@example.com'));
    $sender = User::factory()->create();
    $conversation = Conversation::create([
        'buyer_id' => $this->user->id, 'seller_id' => $sender->id, 'subject' => 'Coche', 'status' => 'active',
    ]);

    actingAs($sender)->post(route('messaging.reply', $conversation), ['message' => 'Hola'])
        ->assertSessionHasNoErrors();

    expect(Message::count())->toBe(1);
    $error = EmailFailures::recent(5)[0];
    expect($error['mailable'])->toBe('NewMessageMail')
        ->and($error['error'])->toContain('SMTP caido')
        ->and($error['error'])->not->toContain('ana@example.com');
});

test('la respuesta del taller al presupuesto avisa por correo al cliente con enlace de baja', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $workshop = Workshop::create(['user_id' => $owner->id, 'name' => 'Talleres Pepe', 'is_verified' => true]);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create();
    $quote = $workshop->quotes()->create([
        'user_id' => $this->user->id, 'vehicle_id' => $vehicle->id, 'work_type' => 'frenos',
        'message' => 'Ruido al frenar', 'vehicle_brand' => 'Seat', 'vehicle_model' => 'Ibiza',
        'vehicle_year' => 2018, 'status' => WorkshopQuote::STATUS_PENDING,
    ]);

    actingAs($owner)->put(route('quotes.respond', $quote), ['amount' => 199.9, 'response_note' => 'Pastillas'])
        ->assertSessionHasNoErrors();

    Mail::assertSent(QuoteAnsweredMail::class, fn (QuoteAnsweredMail $mail) => $mail->hasTo($this->user->email));
    $html = (new QuoteAnsweredMail($this->user->fresh(), $quote->fresh()->load('workshop')))->render();
    expect($html)->toContain('Talleres Pepe')->toContain('199,90')->toContain('/correo/baja/'.$this->user->id.'/presupuesto');

    $this->get(unsubscribeLinkFrom($html))->assertOk();
    expect($this->user->fresh()->wantsEmail('presupuesto'))->toBeTrue();

    $this->post(EmailUnsubscribe::confirmUrl($this->user, 'presupuesto'))->assertRedirect();
    expect($this->user->fresh()->wantsEmail('presupuesto'))->toBeFalse();
});

test('el cliente que apaga los correos de presupuestos recibe el aviso en la app pero no el correo', function () {
    Mail::fake();
    $this->user->setEmailPreference('presupuesto', false);
    $owner = User::factory()->create();
    $workshop = Workshop::create(['user_id' => $owner->id, 'name' => 'Talleres Pepe', 'is_verified' => true]);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create();
    $quote = $workshop->quotes()->create([
        'user_id' => $this->user->id, 'vehicle_id' => $vehicle->id, 'work_type' => 'frenos',
        'message' => 'Ruido al frenar', 'vehicle_brand' => 'Seat', 'vehicle_model' => 'Ibiza',
        'vehicle_year' => 2018, 'status' => WorkshopQuote::STATUS_PENDING,
    ]);

    actingAs($owner)->put(route('quotes.respond', $quote), ['amount' => 100])->assertSessionHasNoErrors();

    expect(Notification::where('user_id', $this->user->id)->count())->toBe(1);
    Mail::assertNotSent(QuoteAnsweredMail::class);
});

test('al invitar a compartir un coche con el correo de una persona con cuenta le llega la invitación', function () {
    Mail::fake();
    $owner = User::factory()->create(['name' => 'Marta Dueña']);
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create(['brand' => 'Seat', 'model' => 'Ibiza']);

    actingAs($owner)->post(route('vehicles.members.store', $vehicle), ['email' => strtoupper($this->user->email)])
        ->assertSessionHasNoErrors();

    Mail::assertSent(VehicleInviteMail::class, fn (VehicleInviteMail $mail) => $mail->hasTo($this->user->email));
    $member = $vehicle->members()->sole();
    $html = (new VehicleInviteMail($this->user, $member->load(['vehicle', 'inviter'])))->render();
    expect($html)->toContain('Marta')->toContain('/invitations/'.$member->token)->toContain('/correo/baja/'.$this->user->id.'/invitacion');
});

test('no se manda invitación si el correo no es de nadie, si falta el correo o si esa persona no quiere invitaciones', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create();

    actingAs($owner)->post(route('vehicles.members.store', $vehicle), ['email' => 'nadie@example.com'])
        ->assertSessionHasNoErrors();
    $this->post(route('vehicles.members.store', $vehicle), [])->assertSessionHasNoErrors();

    $this->user->setEmailPreference('invitacion', false);
    $this->post(route('vehicles.members.store', $vehicle), ['email' => $this->user->email])
        ->assertSessionHasNoErrors();

    Mail::assertNothingSent();
    expect($vehicle->members()->count())->toBe(3);
});

test('un fallo del correo no impide crear la invitación', function () {
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caido'));
    $owner = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($owner))->create();

    actingAs($owner)->post(route('vehicles.members.store', $vehicle), ['email' => $this->user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('error', MailDelivery::FAILURE_MESSAGE)
        ->assertSessionMissing('success');

    expect($vehicle->members()->count())->toBe(1)
        ->and(EmailFailures::recent(5)[0]['mailable'])->toBe('VehicleInviteMail');
});
