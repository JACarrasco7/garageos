<?php

namespace App\Modules\Vehicle\Actions;

use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmTimeline;

class SyncCurrentKmAction
{
    /**
     * Si los km actuales venían de una lectura que se ha quitado o corregido, vuelve a la última buena.
     */
    public function execute(Vehicle $vehicle, int $removedKm): void
    {
        if ($vehicle->current_km !== $removedKm) {
            return;
        }

        $latest = KmTimeline::for($vehicle)->latestKm();

        if ($latest !== null && $latest !== $vehicle->current_km) {
            $vehicle->forceFill(['current_km' => $latest])->saveQuietly();
        }
    }
}
