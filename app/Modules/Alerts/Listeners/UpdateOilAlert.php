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
        if ($entry->type !== 'aceite' && $entry->getOriginal('type') !== 'aceite') {
            return;
        }

        // Cambiar el título o la factura no debe pisar un aviso que el usuario haya ajustado.
        if ($entry->exists && ! $entry->wasRecentlyCreated && ! $entry->wasChanged(['type', 'km_at_service', 'service_date'])) {
            return;
        }

        $latest = MaintenanceEntry::query()
            ->where('vehicle_id', $entry->vehicle_id)
            ->where('type', 'aceite')
            ->orderByDesc('service_date')
            ->orderByDesc('km_at_service')
            ->first();

        if ($entry->wasRecentlyCreated && $entry->exists && ! $latest?->is($entry)) {
            return;
        }

        AlertRule::updateOrCreate(
            ['vehicle_id' => $entry->vehicle_id, 'type' => 'aceite'],
            [
                'trigger_km' => $latest ? $latest->km_at_service + self::INTERVAL_KM : null,
                'trigger_date' => $latest?->service_date->copy()->addMonths(self::INTERVAL_MONTHS),
            ],
        );
    }
}
