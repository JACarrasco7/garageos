<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use Illuminate\Support\Collection;

/**
 * Qué respalda el historial, en datos que un comprador puede comprobar. No es una nota.
 */
class HistorySummary
{
    /**
     * @param  Collection<int, MaintenanceEntry>  $entries  con la relación `document` cargada
     */
    public static function from(Collection $entries, KmTimeline $timeline): array
    {
        return [
            'entries' => $entries->count(),
            'with_invoice' => $entries->filter->hasInvoice()->count(),
            'confirmed' => $entries->where('is_verified', true)->whereNotNull('workshop_id')->count(),
            'first_date' => $entries->min('service_date')?->toDateString(),
            'last_date' => $entries->max('service_date')?->toDateString(),
            'km_readings' => $timeline->readings->count(),
            'km_consistent' => $timeline->isConsistent(),
        ];
    }
}
