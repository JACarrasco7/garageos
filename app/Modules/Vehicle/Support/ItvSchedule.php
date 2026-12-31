<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Alerts\Support\ItvCalendar;
use App\Modules\Maintenance\Support\ItvInspection;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Fechas que rodean a la ITV: la próxima estimada y el plazo de la segunda visita.
 */
class ItvSchedule
{
    /** Meses para repetir una ITV desfavorable o negativa. */
    private const SECOND_VISIT_MONTHS = [
        ItvInspection::RESULT_UNFAVORABLE => 1,
        ItvInspection::RESULT_NEGATIVE => 2,
    ];

    public static function nextAfter(Vehicle $vehicle, ?CarbonInterface $inspectionDate = null): ?string
    {
        if (! (bool) ($vehicle->itv_is_turismo ?? true) || ! $vehicle->registration_date) {
            return null;
        }

        return ItvCalendar::next($vehicle->registration_date, $inspectionDate)->toDateString();
    }

    public static function secondVisitDeadline(string $serviceDate, ?string $result): ?string
    {
        $normalized = ItvInspection::normalizeResult($result);
        $months = self::SECOND_VISIT_MONTHS[$normalized] ?? null;

        if ($months === null) {
            return null;
        }

        return CarbonImmutable::parse($serviceDate)->addMonthsNoOverflow($months)->toDateString();
    }

    public static function deadlineForLatestInspection(Vehicle $vehicle): ?string
    {
        $latest = $vehicle->maintenanceEntries()
            ->where('type', 'itv')
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->first();

        if (! $latest || ! ItvInspection::isUnfavorable($latest->itv_result)) {
            return null;
        }

        return self::secondVisitDeadline($latest->service_date->toDateString(), $latest->itv_result);
    }
}
