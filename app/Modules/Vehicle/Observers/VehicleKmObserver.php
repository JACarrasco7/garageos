<?php

namespace App\Modules\Vehicle\Observers;

use App\Modules\Vehicle\Models\Vehicle;

/**
 * Deja constancia de los km que se ponen al dar de alta o editar el coche.
 */
class VehicleKmObserver
{
    public function created(Vehicle $vehicle): void
    {
        $this->record($vehicle, 'Alta del coche');
    }

    public function updated(Vehicle $vehicle): void
    {
        if ($vehicle->wasChanged('current_km')) {
            $this->record($vehicle, null);
        }
    }

    private function record(Vehicle $vehicle, ?string $notes): void
    {
        $km = $vehicle->current_km;

        if (! $km
            || $vehicle->kmHistory()->where('km', $km)->exists()
            || $vehicle->maintenanceEntries()->where('km_at_service', $km)->exists()
            || $vehicle->expenses()->where('km', $km)->exists()) {
            return;
        }

        $vehicle->kmHistory()->create([
            'created_by' => $vehicle->garage?->user_id,
            'km' => $km,
            'recorded_at' => today(),
            'source' => 'manual',
            'notes' => $notes,
        ]);
    }
}
