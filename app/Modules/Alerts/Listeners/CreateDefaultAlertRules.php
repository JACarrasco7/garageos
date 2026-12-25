<?php

namespace App\Modules\Alerts\Listeners;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Vehicle\Events\VehicleRegistered;

class CreateDefaultAlertRules
{
    public function handle(VehicleRegistered $event): void
    {
        // Nacen sin fecha ni km: el usuario los configura en la ficha del coche.
        foreach (AlertRule::VEHICLE_TYPES as $type) {
            AlertRule::firstOrCreate(['vehicle_id' => $event->vehicle->id, 'type' => $type]);
        }
    }
}
