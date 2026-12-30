<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class PushNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public function failed(Throwable $exception): void
    {
        Log::error('No se ha podido enviar la notificación', [
            'title' => $this->title,
            'error' => $exception->getMessage(),
        ]);
    }

    public function __construct(
        public string $title,
        public string $body,
        public ?string $icon = null,
        public array $data = [],
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toFcm($notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'icon' => $this->icon ?? asset('images/icon.png'),
            'data' => $this->data,
            'sound' => 'default',
        ];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data,
        ];
    }
}
