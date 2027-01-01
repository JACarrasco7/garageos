<?php

namespace App\Mail;

use App\Models\User;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Support\EmailUnsubscribe;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuoteAnsweredMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $recipient,
        public WorkshopQuote $quote,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->quote->workshop->name.' ha respondido a tu presupuesto');
    }

    public function content(): Content
    {
        $amount = number_format((float) $this->quote->amount, 2, ',', '.').' €';

        return new Content(markdown: 'emails.quote-answered', with: [
            'workshop' => $this->quote->workshop->name,
            'vehicle' => trim($this->quote->vehicle_brand.' '.$this->quote->vehicle_model),
            'amount' => $amount,
            'note' => $this->quote->response_note,
            'validUntil' => $this->quote->valid_until?->format('d/m/Y'),
            'url' => route('quotes.index'),
            'unsubscribeUrl' => EmailUnsubscribe::url($this->recipient, 'presupuesto'),
        ]);
    }
}
