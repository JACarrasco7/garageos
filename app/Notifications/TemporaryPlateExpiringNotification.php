<?php

namespace App\Notifications;

use App\Modules\VehicleImport\Models\TemporaryPlate;
use App\Support\EmailFailures;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Throwable;

class TemporaryPlateExpiringNotification extends Notification implements ShouldQueue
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

    public function __construct(public TemporaryPlate $plate) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $import = $this->plate->vehicleImport;

        return (new MailMessage)
            ->subject("La matrícula temporal {$this->plate->plate_number} caduca el {$this->plate->expires_at->format('d/m/Y')}")
            ->greeting("Hola, {$notifiable->name}:")
            ->line("Es la de tu {$import->brand} {$import->model}. Desde ese día no puedes circular con ella.")
            ->action('Ver la importación', route('imports.show', $import))
            ->salutation('GarageOS');
    }
}
