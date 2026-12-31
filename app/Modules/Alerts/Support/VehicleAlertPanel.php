<?php

namespace App\Modules\Alerts\Support;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\ItvSchedule;

/**
 * Lo que necesita la ficha del coche para enseñar y configurar sus avisos.
 */
class VehicleAlertPanel
{
    public static function for(Vehicle $vehicle): array
    {
        $vehicle->loadMissing('latestItvInspection');

        return [
            'vehicle_id' => $vehicle->id,
            // Los coches importados o antiguos pueden no tener sus reglas creadas.
            'rules' => collect(AlertRule::VEHICLE_TYPES)
                ->map(fn (string $type) => AlertRule::firstOrCreate(['vehicle_id' => $vehicle->id, 'type' => $type])->refresh())
                ->concat($vehicle->alertRules()->whereIn('type', AlertRule::EXTRA_TYPES)->oldest('id')->get())
                ->map(fn (AlertRule $rule) => self::present($rule->setRelation('vehicle', $vehicle)))
                ->all(),
            'suggested_itv' => self::suggestedItv($vehicle),
            'suggested_itv_after_done' => ItvSchedule::nextAfter($vehicle, today()),
        ];
    }

    private static function present(AlertRule $rule): array
    {
        $stage = $rule->stage();

        return [
            'id' => $rule->id,
            'type' => $rule->type,
            'label' => $rule->label,
            'trigger_date' => $rule->trigger_date?->toDateString(),
            'trigger_km' => $rule->trigger_km,
            'advance_days' => min($rule->advance_days, 90),
            'advance_km' => $rule->advance_km,
            'is_active' => $rule->is_active,
            'stage' => $stage,
            'message' => $stage ? $rule->message() : null,
        ];
    }

    private static function suggestedItv(Vehicle $vehicle): ?string
    {
        if (! $vehicle->registration_date || ! ($vehicle->itv_is_turismo ?? true)) {
            return null;
        }

        $last = $vehicle->maintenanceEntries()->where('type', 'itv')->max('service_date');

        return ItvCalendar::next($vehicle->registration_date, $last ? now()->parse($last) : null)->toDateString();
    }
}
