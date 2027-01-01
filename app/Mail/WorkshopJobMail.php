<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al taller de un trabajo por confirmar. No lleva nombre, correo, matrícula,
 * coste ni notas del dueño del coche: solo lo justo para reconocer el trabajo.
 */
class WorkshopJobMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $workshopName,
        public string $entryTitle,
        public string $vehicle,
        public string $serviceDate,
        public ?int $km,
        public string $confirmUrl,
        public bool $quickAccess = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Un cliente te pide confirmar un trabajo en '.$this->workshopName);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.workshop-job', with: [
            'workshop' => $this->workshopName,
            'title' => $this->entryTitle,
            'vehicle' => $this->vehicle,
            'date' => $this->serviceDate,
            'km' => $this->km,
            'url' => $this->confirmUrl,
            'quickAccess' => $this->quickAccess,
        ]);
    }
}
