<?php

namespace App\Modules\Vehicle\Services;

use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Vehicle\Models\Vehicle;

/**
 * Avisa al dueño en la app de lo que apunta un invitado en un coche compartido.
 */
class SharedActivityNotifier
{
    public function km(Vehicle $vehicle, User $actor, int $km): void
    {
        $this->notify(
            $vehicle,
            $actor,
            "{$actor->shortName()} ha apuntado los kilómetros de tu {$this->name($vehicle)}",
            number_format($km, 0, ',', '.').' km',
        );
    }

    public function maintenance(Vehicle $vehicle, User $actor, string $title): void
    {
        $this->notify(
            $vehicle,
            $actor,
            "{$actor->shortName()} ha apuntado un trabajo en tu {$this->name($vehicle)}",
            $title,
        );
    }

    public function issue(Vehicle $vehicle, User $actor, string $title): void
    {
        $this->notify(
            $vehicle,
            $actor,
            "{$actor->shortName()} ha apuntado una avería en tu {$this->name($vehicle)}",
            $title,
        );
    }

    private function notify(Vehicle $vehicle, User $actor, string $title, string $body): void
    {
        $ownerId = $vehicle->garage?->user_id;

        if ($ownerId === null || $ownerId === $actor->id) {
            return;
        }

        Notification::create([
            'user_id' => $ownerId,
            'vehicle_id' => $vehicle->id,
            'type' => 'compartido',
            'title' => $title,
            'body' => $body,
            'channel' => 'in_app',
            'data' => ['url' => route('vehicles.show', $vehicle, false)],
        ]);
    }

    private function name(Vehicle $vehicle): string
    {
        return trim("{$vehicle->brand} {$vehicle->model}");
    }
}
