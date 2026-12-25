<?php

namespace App\Modules\Alerts\Listeners;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Maintenance\Models\MaintenanceEntry;

/**
 * Al apuntar un cambio de aceite, el siguiente aviso se coloca solo. El usuario puede cambiarlo.
 */
class UpdateOilAlert
{
    public const INTERVAL_KM = 10000;

    public const INTERVAL_MONTHS = 12;

    public function handle(MaintenanceEntry $entry): void
    {
        if ($entry->type !== 'aceite') {
            return;
        }

        $hasNewer = MaintenanceEntry::query()
            ->where('vehicle_id', $entry->vehicle_id)
            ->where('type', 'aceite')
            ->whereKeyNot($entry->id)
            ->whereDate('service_date', '>', $entry->service_date)
            ->exists();

        if ($hasNewer) {
            return;
        }

        AlertRule::updateOrCreate(
            ['vehicle_id' => $entry->vehicle_id, 'type' => 'aceite'],
            [
                'trigger_km' => $entry->km_at_service + self::INTERVAL_KM,
                'trigger_date' => $entry->service_date->copy()->addMonths(self::INTERVAL_MONTHS),
            ],
        );
    }
}
