<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Support\MaintenancePlan;
use App\Modules\Maintenance\Support\MaintenancePlanAlertSync;
use App\Modules\Vehicle\Models\Vehicle;

class ProposeMaintenancePlanAction
{
    public function __construct(private MaintenancePlanAlertSync $alerts) {}

    /**
     * Rellena solo las tareas que falten, con valores típicos y marcados como orientativos.
     */
    public function execute(Vehicle $vehicle): int
    {
        $existing = $vehicle->maintenancePlanItems()->pluck('type')->all();
        $created = 0;

        foreach (MaintenancePlan::typicalFor($vehicle) as $type => [$km, $months]) {
            if (in_array($type, $existing, true)) {
                continue;
            }

            $vehicle->maintenancePlanItems()->create([
                'type' => $type,
                'interval_km' => $km,
                'interval_months' => $months,
                'is_suggested' => true,
            ]);
            $created++;
        }

        if ($created > 0) {
            $this->alerts->syncPlan($vehicle);
        }

        return $created;
    }
}
