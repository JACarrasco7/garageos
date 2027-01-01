<?php

namespace App\Modules\Alerts\Jobs;

use App\Modules\Alerts\Models\Notification;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Recuerda actualizar los kilómetros de los coches que llevan 60 días sin una lectura nueva.
 */
class RemindStaleKmJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public const STALE_DAYS = 60;

    public const NOTIFICATION_TYPE = 'km_reminder';

    private const CHUNK = 200;

    public function failed(Throwable $exception): void
    {
        Log::error('El recordatorio de kilómetros ha fallado', ['error' => $exception->getMessage()]);
    }

    public function handle(): void
    {
        $limit = today()->subDays(self::STALE_DAYS)->toDateString();

        Vehicle::query()
            ->where('is_active', true)
            ->whereHas('garage.user')
            ->with(['garage.user'])
            ->withMax('kmHistory as last_km_at', 'recorded_at')
            ->withMax(['maintenanceEntries as last_maintenance_at' => fn ($query) => $query->whereNotNull('km_at_service')], 'service_date')
            ->withMax(['expenses as last_expense_at' => fn ($query) => $query->whereNotNull('km')], 'spent_at')
            ->chunkById(self::CHUNK, fn ($vehicles) => $vehicles->each(function (Vehicle $vehicle) use ($limit) {
                try {
                    $this->remind($vehicle, $limit);
                } catch (Throwable $e) {
                    report($e);
                }
            }));
    }

    private function remind(Vehicle $vehicle, string $limit): void
    {
        $since = collect([$vehicle->last_km_at, $vehicle->last_maintenance_at, $vehicle->last_expense_at])
            ->filter()
            ->map(fn (string $date) => CarbonImmutable::parse($date)->toDateString())
            ->max() ?? $vehicle->created_at?->toDateString();

        if ($since === null || $since > $limit) {
            return;
        }

        $user = $vehicle->garage?->user;

        if (! $user) {
            return;
        }

        $alreadySent = Notification::query()
            ->where('user_id', $user->id)
            ->where('vehicle_id', $vehicle->id)
            ->where('type', self::NOTIFICATION_TYPE)
            ->where('data->since', $since)
            ->exists();

        if ($alreadySent) {
            return;
        }

        $inApp = $user->alert_in_app ?? true;
        $email = $user->alert_by_email ?? true;

        if (! $inApp && ! $email) {
            return;
        }

        $name = "{$vehicle->brand} {$vehicle->model}";

        $notification = Notification::create([
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'type' => self::NOTIFICATION_TYPE,
            'title' => '¿Siguen bien los km de tu '.$name.'?',
            'body' => 'Llevas '.self::STALE_DAYS.' días sin actualizar los kilómetros de tu '.$name.'. Apunta los que marca ahora para que el historial siga al día.',
            'channel' => $inApp ? 'in_app' : 'email',
            'data' => [
                'since' => $since,
                'km' => $vehicle->current_km,
                'url' => route('vehicles.show', $vehicle).'#km',
            ],
        ]);

        if ($email) {
            SendAlertJob::dispatch($notification);
        }
    }
}
