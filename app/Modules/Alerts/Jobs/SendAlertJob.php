<?php

namespace App\Modules\Alerts\Jobs;

use App\Mail\VehicleAlertMail;
use App\Modules\Alerts\Models\Notification;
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

    public int $timeout = 30;

    public function __construct(
        public Notification $notification
    ) {}

    public function failed(Throwable $exception): void
    {
        Log::error('No se ha podido enviar el aviso por correo', [
            'notification_id' => $this->notification->id,
            'error' => $exception->getMessage(),
        ]);
    }

    public function handle(): void
    {
        if ($this->notification->user && ($this->notification->user->alert_by_email ?? true) === false) {
            return;
        }

        Mail::to($this->notification->user)->send(new VehicleAlertMail($this->notification));

        $this->notification->update(['sent_at' => now()]);
    }
}
