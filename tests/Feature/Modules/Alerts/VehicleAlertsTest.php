<?php

use App\Mail\VehicleAlertMail;
use App\Models\User;
use App\Modules\Alerts\Jobs\EvaluateAlertsJob;
use App\Modules\Alerts\Jobs\SendAlertJob;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Support\ItvCalendar;
use App\Modules\Documents\Events\DocumentProcessed;
use App\Modules\Documents\Listeners\CreateAlertFromDocument;
use App\Modules\Identity\Models\Garage;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    travelTo(CarbonImmutable::parse('2026-06-15 10:00'));
    Queue::fake([SendAlertJob::class]);

    $this->user = User::factory()->create();
    $garage = Garage::factory()->create(['user_id' => $this->user->id]);
    $this->coche = Vehicle::factory()->create([
        'garage_id' => $garage->id, 'brand' => 'Seat', 'model' => 'León', 'current_km' => 50000, 'is_active' => true,
    ]);
});

function regla(Vehicle $coche, array $datos): AlertRule
{
    return AlertRule::create(['vehicle_id' => $coche->id, 'type' => 'itv', 'advance_days' => 30, 'advance_km' => 1000, ...$datos]);
}

function evaluar(): void
{
    (new EvaluateAlertsJob)->handle();
}

test('avisa una vez al acercarse y otra al vencer, sin repetir', function () {
    regla($this->coche, ['trigger_date' => '2026-06-27']);

    evaluar();
    evaluar();

    expect(Notification::sole()->body)->toBe('La ITV de tu Seat León vence en 12 días.');
    Queue::assertPushed(SendAlertJob::class, 1);

    travelTo(CarbonImmutable::parse('2026-06-30 08:00'));
    evaluar();
    evaluar();

    expect(Notification::latest('id')->first()->body)->toBe('La ITV de tu Seat León venció hace 3 días.')
        ->and(Notification::count())->toBe(2);
});

test('si cambia la fecha se vuelve a avisar', function () {
    $regla = regla($this->coche, ['trigger_date' => '2026-06-20']);
    evaluar();

    $regla->fresh()->update(['trigger_date' => '2026-07-01']);
    evaluar();

    expect(Notification::count())->toBe(2);
});

test('avisa por kilómetros con el texto correcto', function (int $km, ?string $texto) {
    $this->coche->update(['current_km' => $km]);
    regla($this->coche, ['type' => 'aceite', 'trigger_km' => 60000]);

    evaluar();

    expect(Notification::first()?->body)->toBe($texto);
})->with([
    'lejos' => [58000, null],
    'cerca' => [59200, 'Quedan 800 km para el cambio de aceite de tu Seat León.'],
    'justo' => [60000, 'Ya toca el cambio de aceite de tu Seat León.'],
    'pasado' => [61200, 'Tu Seat León va 1.200 km pasado: toca el cambio de aceite.'],
]);

test('no avisa sin configurar, desactivado, lejos o de un coche dado de baja', function (array $datos, bool $activo) {
    $this->coche->update(['is_active' => $activo]);
    regla($this->coche, $datos);

    evaluar();

    expect(Notification::count())->toBe(0);
})->with([
    'sin configurar' => [[], true],
    'desactivado' => [['trigger_date' => '2026-06-20', 'is_active' => false], true],
    'lejos' => [['trigger_date' => '2026-12-01'], true],
    'coche de baja' => [['trigger_date' => '2026-06-20'], false],
]);

test('apuntar un cambio de aceite coloca el siguiente aviso, y uno antiguo no lo retrasa', function () {
    $apuntar = fn (int $km, string $fecha) => $this->coche->maintenanceEntries()->create([
        'type' => 'aceite', 'title' => 'Aceite', 'km_at_service' => $km, 'service_date' => $fecha,
    ]);

    $apuntar(52000, '2026-06-01');
    $apuntar(30000, '2024-06-01');

    $regla = AlertRule::where('type', 'aceite')->sole();
    expect($regla->trigger_km)->toBe(62000)->and($regla->trigger_date->toDateString())->toBe('2027-06-01');
});

test('la ITV estimada sigue los plazos de un turismo', function (string $matriculado, ?string $ultima, string $proxima) {
    $fecha = ItvCalendar::next(CarbonImmutable::parse($matriculado), $ultima ? CarbonImmutable::parse($ultima) : null);

    expect($fecha->toDateString())->toBe($proxima);
})->with([
    'nuevo' => ['2025-03-01', null, '2029-03-01'],
    'entre 4 y 10 años' => ['2021-03-01', null, '2027-03-01'],
    'más de 10 años' => ['2010-03-01', null, '2027-03-01'],
    'con ITV apuntada a los 6' => ['2020-03-01', '2026-02-20', '2028-02-20'],
    'con ITV apuntada con más de 10' => ['2010-03-01', '2026-02-20', '2027-02-20'],
]);

test('el dueño configura su aviso; otro usuario no puede', function () {
    $regla = regla($this->coche, []);
    $datos = ['trigger_date' => '2026-09-01', 'trigger_km' => null, 'advance_days' => 15, 'advance_km' => 1000, 'is_active' => true];

    actingAs(User::factory()->create())->put(route('alert-rules.update', $regla), $datos)->assertForbidden();
    expect($regla->fresh()->trigger_date)->toBeNull();

    actingAs($this->user)->put(route('alert-rules.update', $regla), [...$datos, 'type' => 'seguro'])->assertSessionHasNoErrors();
    expect($regla->fresh()->trigger_date->toDateString())->toBe('2026-09-01')->and($regla->fresh()->type)->toBe('itv');

    actingAs($this->user)->put(route('alert-rules.update', $regla), [...$datos, 'advance_days' => 500])->assertSessionHasErrors('advance_days');
});

test('la ITV vacía no se guarda si no había fecha que quitar', function () {
    $regla = regla($this->coche, ['type' => 'itv']);
    $datos = ['trigger_date' => null, 'advance_days' => 30, 'advance_km' => 1000, 'is_active' => true];

    actingAs($this->user)->put(route('alert-rules.update', $regla), $datos)
        ->assertSessionHasErrors(['trigger_date' => 'Pon la fecha de la próxima ITV.']);

    expect($regla->fresh()->trigger_date)->toBeNull();
});

test('la ITV con fecha manual se puede quedar sin fecha y el mensaje dice que se ha quitado', function () {
    $regla = regla($this->coche, ['type' => 'itv', 'trigger_date' => '2026-09-01']);
    $datos = ['trigger_date' => null, 'advance_days' => 30, 'advance_km' => 1000, 'is_active' => true];

    actingAs($this->user)->put(route('alert-rules.update', $regla), $datos)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Aviso guardado. Se ha quitado la fecha.');

    expect($regla->fresh()->trigger_date)->toBeNull();
});

test('un aviso sin fecha ni kilómetros no se guarda, pero solo con kilómetros sí', function () {
    $regla = regla($this->coche, ['type' => 'seguro']);
    $vacio = ['trigger_date' => null, 'trigger_km' => null, 'advance_days' => 30, 'advance_km' => 1000, 'is_active' => true];

    actingAs($this->user)->put(route('alert-rules.update', $regla), $vacio)
        ->assertSessionHasErrors(['trigger_date', 'trigger_km']);

    expect($regla->fresh()->trigger_date)->toBeNull()->and($regla->fresh()->trigger_km)->toBeNull();

    actingAs($this->user)->put(route('alert-rules.update', $regla), [...$vacio, 'trigger_km' => 62000])
        ->assertSessionHasNoErrors();

    expect($regla->fresh()->trigger_km)->toBe(62000);
});

test('cada uno marca como leídos solo sus avisos', function () {
    regla($this->coche, ['trigger_date' => '2026-06-20']);
    evaluar();
    $aviso = Notification::sole();

    actingAs(User::factory()->create())->post(route('alerts.read', $aviso))->assertForbidden();
    actingAs(User::factory()->create())->post(route('alerts.read-all'));
    expect($aviso->fresh()->read_at)->toBeNull();

    actingAs($this->user)->post(route('alerts.read', $aviso))->assertRedirect();
    expect($aviso->fresh()->read_at)->not->toBeNull();
});

test('las pantallas de avisos y el panel enseñan solo lo que toca', function () {
    regla($this->coche, ['trigger_date' => '2026-06-10']);
    regla($this->coche, ['type' => 'seguro']);

    actingAs($this->user)->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->has('due', 1)
        ->where('due.0.overdue', true));
    actingAs($this->user)->get(route('alerts.index'))->assertOk();
});

test('la evaluación diaria está programada', function () {
    $tareas = collect(app(Schedule::class)->events())->map(fn ($tarea) => $tarea->description);

    expect($tareas)->toContain('avisos-de-vehiculos');
});

test('la ficha del coche trae sus avisos y la ITV estimada', function () {
    $this->coche->update(['registration_date' => '2021-03-01']);

    actingAs($this->user)->get(route('vehicles.show', $this->coche))->assertInertia(fn ($page) => $page
        ->has('alertPanel.rules', 3)
        ->where('alertPanel.rules.0.is_active', true)
        ->where('alertPanel.suggested_itv', '2027-03-01'));
});

test('se añaden avisos propios, se marcan como hechos y se borran', function () {
    $this->travelTo('2026-06-15');
    actingAs($this->user);

    $this->post(route('alert-rules.store', $this->coche), ['type' => 'impuesto', 'trigger_date' => '2026-06-20'])->assertSessionHasNoErrors();
    $this->post(route('alert-rules.store', $this->coche), ['type' => 'custom', 'label' => 'Correa', 'trigger_km' => $this->coche->current_km + 500]);
    $this->post(route('alert-rules.store', $this->coche), ['type' => 'custom', 'trigger_km' => 1])->assertSessionHasErrors('label');
    $this->post(route('alert-rules.store', $this->coche), ['type' => 'bateria'])->assertSessionHasErrors('trigger_date');

    $tax = $this->coche->alertRules()->where('type', 'impuesto')->sole();
    $belt = $this->coche->alertRules()->where('type', 'custom')->sole();
    expect($belt->title())->toStartWith('Correa · ')->and($belt->message())->toContain('Quedan 500 km para «Correa»');

    $this->post(route('alert-rules.complete', $tax));
    $this->post(route('alert-rules.complete', $belt));
    expect($tax->fresh()->trigger_date->toDateString())->toBe('2027-06-20')
        ->and($belt->fresh()->trigger_km)->toBeNull();

    $this->delete(route('alert-rules.destroy', $belt))->assertSessionHasNoErrors();
    $this->delete(route('alert-rules.destroy', $this->coche->alertRules()->where('type', 'itv')->first() ?? AlertRule::create(['vehicle_id' => $this->coche->id, 'type' => 'itv'])))->assertStatus(422);

    actingAs(User::factory()->create());
    $this->post(route('alert-rules.complete', $tax))->assertForbidden();
    $this->delete(route('alert-rules.destroy', $tax))->assertForbidden();
    $this->post(route('alert-rules.store', $this->coche), ['type' => 'impuesto', 'trigger_date' => '2026-06-20'])->assertForbidden();
});

test('sustituir un aviso del mismo tipo borra y crea en la misma transacción', function () {
    regla($this->coche, ['type' => 'impuesto', 'trigger_date' => '2026-07-01']);
    $event = 'eloquent.creating: '.AlertRule::class;
    $levels = [];
    Event::listen($event, function () use (&$levels) {
        $levels[] = DB::transactionLevel();
    });

    try {
        actingAs($this->user)->post(route('alert-rules.store', $this->coche), [
            'type' => 'impuesto', 'trigger_date' => '2026-08-01',
        ])->assertSessionHasNoErrors();
    } finally {
        Event::forget($event);
    }

    expect($levels)->not->toBeEmpty()
        ->and(min($levels))->toBeGreaterThan(0)
        ->and($this->coche->alertRules()->where('type', 'impuesto')->count())->toBe(1)
        ->and($this->coche->alertRules()->where('type', 'impuesto')->sole()->trigger_date->toDateString())->toBe('2026-08-01');
});

test('si falla al crear el aviso nuevo no se pierde el que había', function () {
    $old = regla($this->coche, ['type' => 'impuesto', 'trigger_date' => '2026-07-01']);
    $event = 'eloquent.creating: '.AlertRule::class;
    Event::listen($event, fn () => throw new RuntimeException('fallo al guardar'));

    try {
        actingAs($this->user)->post(route('alert-rules.store', $this->coche), [
            'type' => 'impuesto', 'trigger_date' => '2026-08-01',
        ])->assertStatus(500);
    } finally {
        Event::forget($event);
    }

    expect($this->coche->alertRules()->where('type', 'impuesto')->count())->toBe(1)
        ->and($old->fresh()->trigger_date->toDateString())->toBe('2026-07-01');
});

test('el correo del aviso lleva a la ficha del coche', function () {
    $notification = Notification::create([
        'user_id' => $this->user->id, 'vehicle_id' => $this->coche->id, 'type' => 'itv', 'title' => 'ITV', 'body' => 'Vence en 5 días.', 'channel' => 'in_app',
    ]);

    (new VehicleAlertMail($notification))->assertSeeInHtml('Vence en 5 días.')->assertSeeInHtml(route('vehicles.show', $this->coche));
});

test('subir la ITV o el seguro pone la fecha del aviso y un papel antiguo no la atrasa', function () {
    $rule = regla($this->coche, []);

    foreach (['2027-03-01', '2025-03-01'] as $expiry) {
        $document = $this->coche->documents()->create(['type' => 'itv', 'title' => 'ITV', 'file_path' => 'x.pdf', 'expiry_date' => $expiry]);
        (new CreateAlertFromDocument)->handle(new DocumentProcessed($document));
    }

    expect($rule->fresh()->trigger_date->toDateString())->toBe('2027-03-01');
});

test('la pantalla de avisos enseña lo que viene, aunque falte mucho, y solo lo propio', function () {
    regla($this->coche, ['type' => 'aceite', 'trigger_km' => 58000]);
    regla($this->coche, ['type' => 'itv', 'trigger_date' => '2027-03-01']);
    regla($this->coche, ['type' => 'seguro', 'trigger_date' => '2026-06-01']);
    regla(Vehicle::factory()->create(), ['trigger_date' => '2026-07-01']);

    actingAs($this->user)->get(route('alerts.index'))->assertInertia(fn ($page) => $page
        ->has('upcoming', 3)
        ->where('upcoming.0.stage', 'vencida')
        ->where('upcoming.1.date', '2027-03-01')
        ->where('upcoming.2.km_left', 8000));
});

test('las fechas se pueden pasar al calendario', function () {
    regla($this->coche, ['trigger_date' => '2027-03-01']);
    regla($this->coche, ['type' => 'custom', 'label' => 'Tensor, polea; y correa con un nombre bastante largo para una sola línea', 'trigger_date' => '2027-04-02']);
    regla($this->coche, ['type' => 'aceite', 'trigger_km' => 58000]);

    $calendar = actingAs($this->user)->get(route('alerts.calendar'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->getContent();

    expect(substr_count($calendar, 'BEGIN:VEVENT'))->toBe(2)
        ->and($calendar)->toContain("DTSTART;VALUE=DATE:20270301\r\n", "DTEND;VALUE=DATE:20270302\r\n", 'SUMMARY:ITV · Seat León', 'Tensor\\, polea\\;')
        ->and(collect(explode("\r\n", $calendar))->max(fn ($line) => strlen($line)))->toBeLessThanOrEqual(75);
});

test('la pantalla de avisos enseña las quedadas apuntadas en los próximos 30 días con enlace', function () {
    $base = ['user_id' => $this->user->id, 'description' => 'Salida', 'place' => 'Plaza', 'city' => 'Aracena', 'max_attendees' => null];

    $next = Meetup::create([...$base, 'title' => 'Desayuno', 'starts_at' => now()->addDays(3)->setTime(9, 0)]);
    $next->attendees()->attach($this->user->id);
    $later = Meetup::create([...$base, 'title' => 'Ruta larga', 'starts_at' => now()->addDays(10)->setTime(9, 0)]);
    $later->attendees()->attach($this->user->id);

    $notMine = Meetup::create([...$base, 'title' => 'De otros', 'starts_at' => now()->addDays(2)->setTime(9, 0)]);
    $notMine->attendees()->attach(User::factory()->create()->id);
    $cancelled = Meetup::create([...$base, 'title' => 'Cancelada', 'starts_at' => now()->addDays(4)->setTime(9, 0), 'cancelled_at' => now()]);
    $cancelled->attendees()->attach($this->user->id);
    $hidden = Meetup::create([...$base, 'title' => 'Oculta', 'starts_at' => now()->addDays(5)->setTime(9, 0)]);
    $hidden->forceFill(['hidden_at' => now()])->save();
    $hidden->attendees()->attach($this->user->id);
    $far = Meetup::create([...$base, 'title' => 'Lejana', 'starts_at' => now()->addDays(31)->setTime(9, 0)]);
    $far->attendees()->attach($this->user->id);
    $past = Meetup::create([...$base, 'title' => 'Pasada', 'starts_at' => now()->subDay()->setTime(9, 0)]);
    $past->attendees()->attach($this->user->id);

    actingAs($this->user)->get(route('alerts.index'))->assertInertia(fn ($page) => $page
        ->has('upcoming', 2)
        ->where('upcoming.0.key', 'meetup-'.$next->id)
        ->where('upcoming.0.title', 'Quedada · Desayuno')
        ->where('upcoming.0.date', '2026-06-18')
        ->where('upcoming.0.vehicle_id', null)
        ->where('upcoming.0.url', route('trips.meetups.show', $next, false))
        ->where('upcoming.1.title', 'Quedada · Ruta larga')
        ->where('upcoming.1.date', '2026-06-25'));
});

test('el calendario de avisos incluye las quedadas apuntadas en los próximos 30 días', function () {
    $base = ['user_id' => $this->user->id, 'description' => 'Salida', 'place' => 'Plaza Alta', 'city' => 'Aracena', 'max_attendees' => null];

    $meetup = Meetup::create([...$base, 'title' => 'Desayuno, ruta', 'starts_at' => now()->addDays(3)->setTime(9, 30)]);
    $meetup->attendees()->attach($this->user->id);

    $notMine = Meetup::create([...$base, 'title' => 'De otros', 'starts_at' => now()->addDays(2)->setTime(9, 0)]);
    $notMine->attendees()->attach(User::factory()->create()->id);
    $cancelled = Meetup::create([...$base, 'title' => 'Cancelada', 'starts_at' => now()->addDays(4)->setTime(9, 0), 'cancelled_at' => now()]);
    $cancelled->attendees()->attach($this->user->id);
    $hidden = Meetup::create([...$base, 'title' => 'Oculta', 'starts_at' => now()->addDays(5)->setTime(9, 0)]);
    $hidden->forceFill(['hidden_at' => now()])->save();
    $hidden->attendees()->attach($this->user->id);
    $far = Meetup::create([...$base, 'title' => 'Lejana', 'starts_at' => now()->addDays(31)->setTime(9, 0)]);
    $far->attendees()->attach($this->user->id);

    $calendar = actingAs($this->user)->get(route('alerts.calendar'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->getContent();

    expect(substr_count($calendar, 'BEGIN:VEVENT'))->toBe(1)
        ->and($calendar)
        ->toContain('BEGIN:VTIMEZONE')
        ->toContain('TZID:Europe/Madrid')
        ->toContain('UID:quedada-'.$meetup->id.'@')
        ->toContain("DTSTART;TZID=Europe/Madrid:20260618T093000\r\n")
        ->toContain('SUMMARY:Quedada · Desayuno\\, ruta')
        ->toContain('LOCATION:Plaza Alta\\, Aracena')
        ->toContain('/trips/meetups/'.$meetup->id)
        ->not->toContain('De otros')
        ->not->toContain('Cancelada')
        ->not->toContain('Oculta')
        ->not->toContain('Lejana')
        ->and(collect(explode("\r\n", $calendar))->max(fn ($line) => strlen($line)))->toBeLessThanOrEqual(75);
});
