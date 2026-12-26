<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Maintenance\Support\MaintenancePlanAlertSync;
use App\Modules\Vehicle\Models\Vehicle;

class SaveMaintenancePlanItemAction
{
    public function __construct(private MaintenancePlanAlertSync $alerts) {}

    public function execute(Vehicle $vehicle, array $data, ?MaintenanceInterval $item = null): MaintenanceInterval
    {
        $item ??= $vehicle->maintenancePlanItems()->make([
            'type' => $data['type'],
            'is_suggested' => false,
        ]);

        $item->fill([
            'interval_km' => $data['interval_km'] ?? null,
            'interval_months' => $data['interval_months'] ?? null,
            'name' => $item->type === 'otra' ? ($data['name'] ?? null) : null,
        ]);
        $item->is_suggested = false;
        $item->save();

        $this->alerts->syncItem($vehicle, $item);

        return $item;
    }

    public function confirm(MaintenanceInterval $item): void
    {
        if ($item->is_suggested) {
            $item->update(['is_suggested' => false]);
        }

        $this->alerts->syncItem($item->vehicle, $item);
    }
}
