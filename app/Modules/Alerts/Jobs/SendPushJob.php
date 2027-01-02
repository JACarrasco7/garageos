<?php

namespace App\Modules\Alerts\Jobs;

use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Support\PushSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Manda un aviso ya guardado a los móviles del usuario. Va por la cola y reintenta con
 * espera creciente; si el servicio de push falla, se apunta y la app sigue igual.
 */
class SendPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> segundos de espera creciente entre intentos */
    public array $backoff = [60, 300];

    public int $timeout = 30;

    public function __construct(public Notification $notification) {}

    public function failed(Throwable $exception): void
    {
        Log::error('No se ha podido enviar el aviso al móvil', [
            'notification_id' => $this->notification->id,
            'error' => $exception->getMessage(),
        ]);
    }

    public function handle(PushSender $sender): void
    {
        if ($this->notification->channel !== 'in_app' || $this->notification->push_sent_at !== null) {
            return;
        }

        $user = $this->notification->user;

        if ($user === null || $user->alert_in_app === false || ! $sender->enabled()) {
            return;
        }

        try {
            $sender->send($this->notification);
        } catch (Throwable $e) {
            if ($this->canRetry()) {
                throw $e;
            }

            $this->failed($e);
        }
    }

    private function canRetry(): bool
    {
        if ($this->job === null || $this->job->getConnectionName() === 'sync') {
            return false;
        }

        return $this->attempts() < $this->tries;
    }
}
