<?php

namespace App\Modules\Alerts\Support;

use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Vehicle\Models\Vehicle;

/**
 * Lo que necesita la ficha del coche para enseñar y configurar sus avisos.
 */
class VehicleAlertPanel
{
    public static function for(Vehicle $vehicle): array
    {
        return [
            'rules' => collect(AlertRule::VEHICLE_TYPES)->map(function (string $type) use ($vehicle) {
                // Los coches importados o antiguos pueden no tener sus reglas creadas.
                $rule = AlertRule::firstOrCreate(['vehicle_id' => $vehicle->id, 'type' => $type])
                    ->refresh()
                    ->setRelation('vehicle', $vehicle);

                return [
                    'id' => $rule->id,
                    'type' => $rule->type,
                    'trigger_date' => $rule->trigger_date?->toDateString(),
                    'trigger_km' => $rule->trigger_km,
                    'advance_days' => min($rule->advance_days, 90),
                    'advance_km' => $rule->advance_km,
                    'is_active' => $rule->is_active,
                    'stage' => $rule->stage(),
                    'message' => $rule->stage() ? $rule->message() : null,
                ];
            })->all(),
            'suggested_itv' => self::suggestedItv($vehicle),
        ];
    }

    private static function suggestedItv(Vehicle $vehicle): ?string
    {
        if (! $vehicle->registration_date) {
            return null;
        }

        $last = $vehicle->maintenanceEntries()->where('type', 'itv')->max('service_date');

        return ItvCalendar::next($vehicle->registration_date, $last ? now()->parse($last) : null)->toDateString();
    }
}
