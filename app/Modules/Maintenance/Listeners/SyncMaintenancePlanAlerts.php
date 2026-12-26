<?php

namespace App\Modules\Maintenance\Listeners;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Support\MaintenancePlanAlertSync;

class SyncMaintenancePlanAlerts
{
    public function __construct(private MaintenancePlanAlertSync $alerts) {}

    public function saved(MaintenanceEntry $entry): void
    {
        if (! $entry->wasRecentlyCreated && ! $entry->wasChanged(['type', 'title', 'km_at_service', 'service_date'])) {
            return;
        }

        $this->alerts->syncOtherItems($entry->vehicle);
    }

    public function deleted(MaintenanceEntry $entry): void
    {
        $this->alerts->syncOtherItems($entry->vehicle);
    }
}
