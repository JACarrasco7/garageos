<?php

namespace App\Mail;

use App\Models\User;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Support\EmailUnsubscribe;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso de un cambio de estado del presupuesto a la otra parte: anulado, rechazado, aceptado o declinado.
 */
class QuoteStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $recipient,
        public WorkshopQuote $quote,
        public string $headline,
        public string $summary,
        public string $url,
        public string $buttonLabel = 'Ver el presupuesto',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.quote-status', with: [
            'headline' => $this->headline,
            'summary' => $this->summary,
            'work' => MaintenanceEntry::typeLabel((string) $this->quote->work_type),
            'vehicle' => trim($this->quote->vehicle_brand.' '.$this->quote->vehicle_model),
            'url' => $this->url,
            'buttonLabel' => $this->buttonLabel,
            'unsubscribeUrl' => EmailUnsubscribe::url($this->recipient, 'presupuesto'),
        ]);
    }
}
