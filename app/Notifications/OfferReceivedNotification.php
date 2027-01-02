<?php

namespace App\Notifications;

use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Support\EmailFailures;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Throwable;

class OfferReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> segundos de espera creciente entre intentos */
    public array $backoff = [60, 300];

    public int $timeout = 30;

    public function failed(Throwable $exception): void
    {
        EmailFailures::record(self::class, $exception);
    }

    public function __construct(
        public MarketplaceListing $listing,
        public float $offerAmount,
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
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
