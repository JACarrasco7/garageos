<?php

use App\Models\User;
use App\Modules\Alerts\Jobs\EvaluateAlertsJob;
use App\Modules\Alerts\Jobs\SendAlertJob;
use App\Modules\Alerts\Jobs\SendPushJob;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Models\PushSubscription;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    travelTo(CarbonImmutable::parse('2026-06-15 10:00'));
    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'brand' => 'Seat', 'model' => 'León', 'current_km' => 50000, 'is_active' => true,
    ]);
    $this->rule = AlertRule::create([
        'vehicle_id' => $this->vehicle->id, 'type' => 'itv',
        'trigger_date' => '2026-08-14', 'advance_days' => 60, 'advance_km' => 1000, 'is_active' => true,
    ]);
});

test('la ITV avisa una vez a 60, 30 y 7 días y al caducar, sin repetir cada tramo', function () {
    Queue::fake([SendAlertJob::class]);
    $evaluar = fn () => (new EvaluateAlertsJob)->handle();

    $evaluar();
    $evaluar();
    expect(Notification::sole()->data['stage'])->toBe('dias_60');

    travelTo(CarbonImmutable::parse('2026-07-15 10:00'));
    $evaluar();
    $evaluar();
    expect(Notification::latest('id')->first()->data['stage'])->toBe('dias_30')
        ->and(Notification::count())->toBe(2);

    travelTo(CarbonImmutable::parse('2026-08-07 10:00'));
    $evaluar();
    expect(Notification::latest('id')->first()->data['stage'])->toBe('dias_7')
        ->and(Notification::count())->toBe(3);

    travelTo(CarbonImmutable::parse('2026-08-16 10:00'));
    $evaluar();
    $evaluar();
    expect(Notification::latest('id')->first()->data['stage'])->toBe('vencida')
        ->and(Notification::count())->toBe(4);
});

test('los avisos respetan las preferencias de app y correo', function () {
    Queue::fake([SendAlertJob::class, SendPushJob::class]);
    $this->user->forceFill(['alert_in_app' => true, 'alert_by_email' => false])->save();
    PushSubscription::create([
        'user_id' => $this->user->id,
        'endpoint' => 'https://push.example.com/abc',
        'p256dh' => 'clave',
        'auth' => 'secreto',
    ]);
    $this->rule->update(['trigger_date' => '2026-06-25']);

    (new EvaluateAlertsJob)->handle();

    expect(Notification::sole()->channel)->toBe('in_app');
    Queue::assertNotPushed(SendAlertJob::class);
    Queue::assertPushed(SendPushJob::class);

    Notification::query()->delete();
    Queue::fake([SendAlertJob::class, SendPushJob::class]);
    $this->user->forceFill(['alert_in_app' => false, 'alert_by_email' => true])->save();
    $this->rule->update(['trigger_date' => '2026-06-20']);

    (new EvaluateAlertsJob)->handle();

    expect(Notification::sole()->channel)->toBe('email');
    Queue::assertPushed(SendAlertJob::class);
    Queue::assertNotPushed(SendPushJob::class);
});

test('el dueño cambia sus preferencias de avisos en el perfil', function () {
    actingAs($this->user)->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('alertInApp', true)
            ->where('alertByEmail', true));

    actingAs($this->user)
        ->patch(route('profile.alerts'), ['in_app' => false, 'email' => true])
        ->assertSessionHasNoErrors();

    expect($this->user->fresh()->alert_in_app)->toBeFalse()
        ->and($this->user->fresh()->alert_by_email)->toBeTrue();
});

test('el margen de días elegido por el usuario también se aplica a la ITV', function () {
    Queue::fake([SendAlertJob::class]);
    $evaluar = fn () => (new EvaluateAlertsJob)->handle();
    $this->rule->update(['advance_days' => 15]);

    $evaluar();
    expect(Notification::count())->toBe(0);

    travelTo(CarbonImmutable::parse('2026-07-29 10:00'));
    $evaluar();
    expect(Notification::count())->toBe(0);

    travelTo(CarbonImmutable::parse('2026-07-30 10:00'));
    $evaluar();
    expect(Notification::sole()->data['stage'])->toBe('dias_15');

    travelTo(CarbonImmutable::parse('2026-08-07 10:00'));
    $evaluar();
    expect(Notification::latest('id')->first()->data['stage'])->toBe('dias_7')
        ->and(Notification::count())->toBe(2);
});

test('con solo el correo activado la campana y la lista no cuentan avisos que no enseñan', function () {
    Queue::fake([SendAlertJob::class, SendPushJob::class]);
    $this->user->forceFill(['alert_in_app' => false, 'alert_by_email' => true])->save();
    $this->rule->update(['advance_days' => 30, 'trigger_date' => '2026-06-25']);

    (new EvaluateAlertsJob)->handle();

    expect(Notification::sole()->channel)->toBe('email');

    actingAs($this->user)->get(route('alerts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('unread', 0)
            ->where('unreadAlerts', 0)
            ->has('alerts.data', 0));
});

test('si se registra una ITV nueva se cancelan los avisos antiguos y se avisa del nuevo objetivo', function () {
    Queue::fake([SendAlertJob::class]);
    $evaluar = fn () => (new EvaluateAlertsJob)->handle();

    $this->rule->update(['trigger_date' => '2026-06-27']);
    $evaluar();
    expect(Notification::count())->toBe(1);

    actingAs($this->user)->post(route('itv.store', $this->vehicle), [
        'service_date' => '2026-06-13',
        'km' => 50000,
        'result' => 'favorable',
        'next_date' => '2027-06-15',
    ])->assertSessionHasNoErrors();

    $this->rule->refresh();
    expect($this->rule->trigger_date->toDateString())->toBe('2027-06-15')
        ->and($this->rule->last_triggered)->toBeNull();

    $evaluar();
    expect(Notification::count())->toBe(1);

    actingAs($this->user)->post(route('itv.store', $this->vehicle), [
        'service_date' => '2026-06-15',
        'km' => 50000,
        'result' => 'favorable',
        'next_date' => '2026-06-25',
    ])->assertSessionHasNoErrors();

    $evaluar();
    expect(Notification::count())->toBe(2)
        ->and(Notification::latest('id')->first()->data['target'])->toStartWith('2026-06-25');
});
