<?php

namespace App\Mail;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Support\EmailUnsubscribe;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al taller cuando un cliente le pide presupuesto. Solo lleva lo que el cliente aceptó compartir.
 */
class WorkshopQuoteRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public WorkshopQuote $quote) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Un cliente te pide presupuesto en '.$this->quote->workshop->name);
    }

    public function content(): Content
    {
        $owner = $this->quote->workshop?->user;

        return new Content(markdown: 'emails.workshop-quote-request', with: [
            'workshop' => $this->quote->workshop->name,
            'work' => MaintenanceEntry::typeLabel((string) $this->quote->work_type),
            'vehicle' => trim(implode(' ', array_filter([
                $this->quote->vehicle_brand,
                $this->quote->vehicle_model,
                $this->quote->vehicle_year,
            ]))),
            'km' => $this->quote->vehicle_km,
            'message' => $this->quote->message,
            'url' => route('workshops.mine'),
            'unsubscribeUrl' => $owner !== null ? EmailUnsubscribe::url($owner, 'presupuesto') : null,
        ]);
    }
}
