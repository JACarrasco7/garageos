<?php

use App\Models\User;
use App\Modules\Alerts\Jobs\RemindStaleKmJob;
use App\Modules\Alerts\Jobs\SendAlertJob;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\travelTo;

beforeEach(function () {
    travelTo(CarbonImmutable::parse('2026-06-15 10:00'));
    Queue::fake([SendAlertJob::class]);

    $this->user = User::factory()->create();
    $this->vehicle = Vehicle::factory()->for(Garage::factory()->for($this->user))->create([
        'brand' => 'Seat', 'model' => 'León', 'current_km' => 50000, 'is_active' => true,
    ]);
    $this->vehicle->kmHistory()->delete();
});

function leerKm(Vehicle $vehicle, string $fecha): void
{
    $vehicle->kmHistory()->create(['km' => $vehicle->current_km, 'recorded_at' => $fecha]);
}

test('recuerda actualizar los km tras 60 días sin una lectura nueva, sin repetir', function () {
    leerKm($this->vehicle, '2026-04-15');

    (new RemindStaleKmJob)->handle();
    (new RemindStaleKmJob)->handle();

    $aviso = Notification::sole();
    expect($aviso->type)->toBe('km_reminder')
        ->and($aviso->channel)->toBe('in_app')
        ->and($aviso->body)->toContain('60 días', 'Seat León')
        ->and($aviso->data['since'])->toBe('2026-04-15')
        ->and($aviso->data['url'])->toEndWith('#km');
    Queue::assertPushed(SendAlertJob::class, 1);
});

test('no recuerda si los km se actualizaron hace menos de 60 días ni en coches desactivados', function () {
    leerKm($this->vehicle, '2026-05-20');

    (new RemindStaleKmJob)->handle();
    expect(Notification::count())->toBe(0);

    $this->vehicle->update(['is_active' => false]);
    $this->vehicle->kmHistory()->update(['recorded_at' => '2026-04-15']);

    (new RemindStaleKmJob)->handle();
    expect(Notification::count())->toBe(0);
});

test('el correo solo sale si el usuario lo tiene activado y sin preferencias no avisa', function () {
    leerKm($this->vehicle, '2026-04-15');
    $this->user->forceFill(['alert_in_app' => true, 'alert_by_email' => false])->save();

    (new RemindStaleKmJob)->handle();

    expect(Notification::sole()->channel)->toBe('in_app');
    Queue::assertNotPushed(SendAlertJob::class);

    Notification::query()->delete();
    Queue::fake([SendAlertJob::class]);
    $this->user->forceFill(['alert_in_app' => false, 'alert_by_email' => false])->save();

    (new RemindStaleKmJob)->handle();

    expect(Notification::count())->toBe(0);
    Queue::assertNotPushed(SendAlertJob::class);
});

test('al apuntar km nuevos se vuelve a recordar solo tras otros 60 días', function () {
    leerKm($this->vehicle, '2026-04-15');
    (new RemindStaleKmJob)->handle();
    expect(Notification::count())->toBe(1);

    leerKm($this->vehicle, '2026-06-15');
    travelTo(CarbonImmutable::parse('2026-08-15 10:00'));
    (new RemindStaleKmJob)->handle();

    expect(Notification::count())->toBe(2)
        ->and(Notification::latest('id')->first()->data['since'])->toBe('2026-06-15');
});

test('no recuerda si los km se apuntaron en un trabajo o en un gasto reciente', function () {
    leerKm($this->vehicle, '2026-04-01');
    $this->vehicle->maintenanceEntries()->create([
        'type' => 'itv', 'title' => 'ITV', 'km_at_service' => 50500, 'service_date' => '2026-06-01',
    ]);

    (new RemindStaleKmJob)->handle();
    expect(Notification::count())->toBe(0);

    $this->vehicle->maintenanceEntries()->delete();
    $this->vehicle->expenses()->create([
        'category' => 'combustible', 'amount' => 50, 'spent_at' => '2026-06-10', 'km' => 51200,
    ]);

    (new RemindStaleKmJob)->handle();
    expect(Notification::count())->toBe(0);
});

test('un trabajo o un gasto sin km no cuentan como lectura nueva', function () {
    leerKm($this->vehicle, '2026-04-01');
    $this->vehicle->maintenanceEntries()->create([
        'type' => 'itv', 'title' => 'ITV', 'km_at_service' => null, 'service_date' => '2026-06-01',
    ]);
    $this->vehicle->expenses()->create([
        'category' => 'seguro', 'amount' => 300, 'spent_at' => '2026-06-10', 'km' => null,
    ]);

    (new RemindStaleKmJob)->handle();

    expect(Notification::sole()->data['since'])->toBe('2026-04-01');
});

test('el recordatorio de kilómetros está programado a diario', function () {
    $tareas = collect(app(Schedule::class)->events())->map(fn ($tarea) => $tarea->description);

    expect($tareas)->toContain('recordatorio-kilometros');
});
