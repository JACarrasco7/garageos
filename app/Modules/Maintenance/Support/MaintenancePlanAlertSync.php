<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Alerts\Listeners\UpdateOilAlert;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Str;

/**
 * Lleva las tareas del plan a los avisos de siempre: reutiliza el del aceite y crea uno por tarea.
 */
class MaintenancePlanAlertSync
{
    public function syncPlan(Vehicle $vehicle): void
    {
        $this->syncAceite($vehicle, MaintenancePlan::latestEntry($vehicle, 'aceite'));
        $this->syncOtherItems($vehicle);
    }

    public function syncOtherItems(Vehicle $vehicle): void
    {
        $vehicle->maintenancePlanItems()
            ->where('type', '!=', 'aceite')
            ->get()
            ->each(fn (MaintenanceInterval $item) => $this->syncItem($vehicle, $item));
    }

    public function syncItem(Vehicle $vehicle, MaintenanceInterval $item): void
    {
        if ($item->type === 'aceite') {
            $this->syncAceite($vehicle, MaintenancePlan::latestEntry($vehicle, 'aceite'));

            return;
        }

        $rule = AlertRule::where('vehicle_id', $vehicle->id)
            ->where('maintenance_interval_id', $item->id)
            ->first();
        $latest = MaintenancePlan::latestEntry($vehicle, $item->type, $item->name);

        if (! $latest || (! $item->interval_km && ! $item->interval_months)) {
            $rule?->delete();

            return;
        }

        $next = MaintenancePlan::nextDue($item, $latest);

        AlertRule::updateOrCreate(
            ['vehicle_id' => $vehicle->id, 'maintenance_interval_id' => $item->id],
            [
                'type' => 'custom',
                'label' => Str::limit(MaintenancePlan::labelFor($item), 77),
                'trigger_km' => $next['km'],
                'trigger_date' => $next['date'],
                'is_active' => true,
            ],
        );
    }

    public function syncAceite(Vehicle $vehicle, ?MaintenanceEntry $latest): void
    {
        $item = $vehicle->maintenancePlanItems()->where('type', 'aceite')->first();
        $intervalKm = $item ? $item->interval_km : UpdateOilAlert::INTERVAL_KM;
        $intervalMonths = $item ? $item->interval_months : UpdateOilAlert::INTERVAL_MONTHS;

        AlertRule::updateOrCreate(
            ['vehicle_id' => $vehicle->id, 'type' => 'aceite'],
            [
                'trigger_km' => ($latest && $intervalKm && $latest->km_at_service !== null) ? $latest->km_at_service + $intervalKm : null,
                'trigger_date' => ($latest && $intervalMonths)
                    ? $latest->service_date->copy()->addMonthsNoOverflow($intervalMonths)->toDateString()
                    : null,
            ],
        );
    }
}
