<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Maintenance\Support\MaintenancePlanAlertSync;

class DeleteMaintenancePlanItemAction
{
    public function __construct(private MaintenancePlanAlertSync $alerts) {}

    public function execute(MaintenanceInterval $item): void
    {
        $vehicle = $item->vehicle;

        AlertRule::where('maintenance_interval_id', $item->id)->delete();
        $item->delete();

        if ($vehicle) {
            $this->alerts->syncPlan($vehicle);
        }
    }
}
