<?php

namespace App\Mail;

use App\Models\User;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Support\EmailUnsubscribe;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VehicleInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $recipient,
        public VehicleMember $member,
    ) {}

    public function envelope(): Envelope
    {
        $vehicle = $this->member->vehicle;
        $who = $this->member->inviter?->shortName() ?? 'Un usuario';

        return new Envelope(subject: "{$who} te invita a compartir su {$vehicle->brand} {$vehicle->model}");
    }

    public function content(): Content
    {
        $vehicle = $this->member->vehicle;

        return new Content(markdown: 'emails.vehicle-invite', with: [
            'inviter' => $this->member->inviter?->shortName() ?? 'Un usuario',
            'vehicle' => trim($vehicle->brand.' '.$vehicle->model),
            'url' => route('shared.invites.show', $this->member->token),
            'expiresAt' => $this->member->expires_at->format('d/m/Y'),
            'unsubscribeUrl' => EmailUnsubscribe::url($this->recipient, 'invitacion'),
        ]);
    }
}
