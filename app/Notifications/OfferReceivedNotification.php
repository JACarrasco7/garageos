<?php

namespace App\Notifications;

use App\Modules\Marketplace\Models\MarketplaceListing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class OfferReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public function failed(Throwable $exception): void
    {
        Log::error('No se ha podido enviar el aviso de oferta', [
            'listing_id' => $this->listing->id,
            'error' => $exception->getMessage(),
        ]);
    }

    public function __construct(
        public MarketplaceListing $listing,
        public float $offerAmount,
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toFcm($notifiable): array
    {
        return [
            'title' => '¡Nueva oferta para tu vehículo!',
            'body' => "Alguien ofreció {$offerAmount}€ por {$this->listing->title}",
            'icon' => asset('images/icon.png'),
            'data' => [
                'type' => 'offer',
                'listing_id' => $this->listing->id,
                'amount' => $this->offerAmount,
            ],
            'sound' => 'default',
        ];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'offer',
            'listing_id' => $this->listing->id,
            'amount' => $this->offerAmount,
            'title' => $this->listing->title,
        ];
    }
}
