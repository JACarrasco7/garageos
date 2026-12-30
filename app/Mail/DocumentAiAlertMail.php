<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentAiAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $alertSubject, public string $alertBody) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->alertSubject);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.document-ai-alert', with: [
            'body' => $this->alertBody,
        ]);
    }
}
