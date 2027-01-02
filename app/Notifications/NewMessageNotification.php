<?php

namespace App\Notifications;

use App\Modules\Messaging\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class NewMessageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public function failed(Throwable $exception): void
    {
        Log::error('No se ha podido enviar el aviso de mensaje', [
            'message_id' => $this->message->id,
            'error' => $exception->getMessage(),
        ]);
    }

    public function __construct(
        public Message $message,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'message',
            'conversation_id' => $this->message->conversation_id,
            'message_id' => $this->message->id,
            'sender' => $this->message->sender->shortName(),
            'content' => $this->message->content,
        ];
    }
}
