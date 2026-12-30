<?php

namespace App\Modules\Alerts\Jobs;

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 15;

    public function __construct(
        public User $user,
        public AlertRule $rule
    ) {}

    public function failed(Throwable $exception): void
    {
        Log::error('No se ha podido enviar el aviso push', [
            'user_id' => $this->user->id,
            'error' => $exception->getMessage(),
        ]);
    }

    public function handle(): void
    {
        if (! $this->user->fcm_token) {
            return;
        }

        try {
            $messaging = app('firebase.messaging');
            $messaging->send([
                'token' => $this->user->fcm_token,
                'notification' => [
                    'title' => $this->rule->title(),
                    'body' => $this->rule->message(),
                ],
                'data' => [
                    'vehicle_id' => (string) $this->rule->vehicle_id,
                    'type' => $this->rule->type,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('FCM send failed', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
