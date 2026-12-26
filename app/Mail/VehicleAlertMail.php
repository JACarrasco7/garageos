<?php

namespace App\Mail;

use App\Modules\Alerts\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VehicleAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Notification $notification) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->notification->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.vehicle-alert', with: [
            'body' => $this->notification->body,
            'url' => route('vehicles.show', $this->notification->vehicle_id).'#alerts',
        ]);
    }
}
