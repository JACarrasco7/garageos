<?php

namespace App\Modules\Alerts\Jobs;

use App\Mail\VehicleAlertMail;
use App\Modules\Alerts\Models\Notification;
use App\Support\EmailFailures;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> segundos de espera creciente entre intentos */
    public array $backoff = [60, 300];

    public int $timeout = 30;

    /** Tipos de aviso que se pueden desactivar por tipo en Configuración. */
    private const EMAIL_TYPES = ['itv', 'seguro'];

    public function __construct(
        public Notification $notification
    ) {}

    public function failed(Throwable $exception): void
    {
        EmailFailures::record(VehicleAlertMail::class, $exception);

        Log::error('No se ha podido enviar el aviso por correo', [
            'notification_id' => $this->notification->id,
            'error' => $exception->getMessage(),
        ]);
    }

    public function handle(): void
    {
        $user = $this->notification->user;

        if ($user === null || $this->notification->sent_at !== null) {
            return;
        }

        if (($user->alert_by_email ?? true) === false) {
            return;
        }

        if (in_array($this->notification->type, self::EMAIL_TYPES, true) && ! $user->wantsEmail($this->notification->type)) {
            return;
        }

        try {
            Mail::to($user)->send(new VehicleAlertMail($this->notification));
        } catch (Throwable $e) {
            if ($this->canRetry()) {
                throw $e;
            }

            // Agotados los intentos (o sin cola real): se apunta el fallo y el resto de la app sigue.
            EmailFailures::record(VehicleAlertMail::class, $e);

            return;
        }

        $this->notification->update(['sent_at' => now()]);
    }

    private function canRetry(): bool
    {
        if ($this->job === null || $this->job->getConnectionName() === 'sync') {
            return false;
        }

        return $this->attempts() < $this->tries;
    }
}
