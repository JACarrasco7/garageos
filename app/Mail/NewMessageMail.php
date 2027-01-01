<?php

namespace App\Mail;

use App\Models\User;
use App\Modules\Messaging\Models\Message;
use App\Support\EmailUnsubscribe;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class NewMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $recipient,
        public Message $message,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nuevo mensaje de '.($this->message->sender?->shortName() ?? 'un usuario'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.new-message', with: [
            'sender' => $this->message->sender?->shortName() ?? 'Un usuario',
            'preview' => Str::limit(trim($this->message->content), 200),
            'url' => route('messaging.show', $this->message->conversation_id),
            'unsubscribeUrl' => EmailUnsubscribe::url($this->recipient, 'mensaje'),
        ]);
    }
}
