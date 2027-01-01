<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WorkshopClaimResolvedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $recipient,
        public string $claimSubject,
        public string $claimBody,
        public string $claimUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->claimSubject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.workshop-claim-resolved', with: [
            'body' => $this->claimBody,
            'url' => $this->claimUrl,
            'settingsUrl' => route('profile.edit'),
        ]);
    }
}
