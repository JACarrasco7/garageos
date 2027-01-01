<?php

use App\Models\User;
use App\Modules\Alerts\Jobs\SendAlertJob;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\EmailFailures;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

function avisoDeItv(User $user): Notification
{
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create(['brand' => 'Seat', 'model' => 'León']);

    return Notification::create([
        'user_id' => $user->id,
        'vehicle_id' => $vehicle->id,
        'type' => 'itv',
        'title' => 'ITV · Seat León',
        'body' => 'La ITV vence en 5 días.',
        'channel' => 'in_app',
    ]);
}

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'ana@example.com']);
});

test('un aviso fallido se reintenta con espera creciente y el fallo se apunta una sola vez al agotar los intentos', function () {
    config(['queue.default' => 'database']);
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caido para ana@example.com'));
    $aviso = avisoDeItv($this->user);

    SendAlertJob::dispatch($aviso);
    expect(DB::table('jobs')->count())->toBe(1);

    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();
    $job = DB::table('jobs')->sole();
    $firstWait = $job->available_at - now()->timestamp;
    expect($job->attempts)->toBe(1)
        ->and($firstWait)->toBeGreaterThanOrEqual(55)->toBeLessThanOrEqual(65)
        ->and(EmailFailures::recent())->toBe([])
        ->and($aviso->fresh()->sent_at)->toBeNull();

    $this->travel(61)->seconds();
    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();
    $job = DB::table('jobs')->sole();
    $secondWait = $job->available_at - now()->timestamp;
    expect($job->attempts)->toBe(2)
        ->and($secondWait)->toBeGreaterThan($firstWait)
        ->and(EmailFailures::recent())->toBe([]);

    $this->travel(301)->seconds();
    $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->run();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and($aviso->fresh()->sent_at)->toBeNull();

    $failures = EmailFailures::recent();
    expect($failures)->toHaveCount(1)
        ->and($failures[0]['mailable'])->toBe('VehicleAlertMail')
        ->and($failures[0]['error'])->toContain('SMTP caido')
        ->and($failures[0]['error'])->not->toContain('ana@example.com');
});

test('con cola síncrona un aviso fallido no rompe la acción y deja el fallo apuntado una sola vez', function () {
    config(['queue.default' => 'sync']);
    Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caido'));
    $aviso = avisoDeItv($this->user);

    SendAlertJob::dispatch($aviso);

    expect(DB::table('jobs')->count())->toBe(0)
        ->and($aviso->fresh()->sent_at)->toBeNull()
        ->and(EmailFailures::recent())->toHaveCount(1)
        ->and(EmailFailures::recent()[0]['mailable'])->toBe('VehicleAlertMail');
});

test('el aviso por correo pide tres intentos con esperas crecientes', function () {
    $job = new SendAlertJob(avisoDeItv($this->user));

    expect($job->tries)->toBe(3)
        ->and($job->backoff)->toHaveCount(2)
        ->and($job->backoff[1])->toBeGreaterThan($job->backoff[0]);
});
