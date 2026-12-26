<?php

namespace App\Modules\Maintenance\Support;

use App\Enums\FuelType;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmTimeline;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * El plan de mantenimiento de un coche: tareas, valores típicos y próxima vez.
 */
class MaintenancePlan
{
    public const TASK_TYPES = ['aceite', 'filtros', 'frenos', 'correa', 'neumaticos', 'bateria', 'liquidos', 'otra'];

    public const TASK_LABELS = [
        'aceite' => 'Cambio de aceite',
        'filtros' => 'Filtros',
        'frenos' => 'Frenos',
        'correa' => 'Correa de distribución',
        'neumaticos' => 'Neumáticos',
        'bateria' => 'Batería',
        'liquidos' => 'Líquidos',
        'otra' => 'Otra tarea',
    ];

    /** Cómo se llama el trabajo equivalente en el historial de mantenimiento. */
    public const ENTRY_TYPES = [
        'aceite' => 'aceite',
        'filtros' => 'filtros',
        'frenos' => 'frenos',
        'correa' => 'distribucion',
        'neumaticos' => 'neumaticos',
        'bateria' => 'bateria',
        'liquidos' => 'liquidos',
        'otra' => 'otro',
    ];

    /** Valores orientativos [km, meses] según el combustible. Un eléctrico no lleva aceite ni correa. */
    private const TYPICAL = [
        'gasolina' => [
            'aceite' => [15000, 12],
            'filtros' => [30000, 24],
            'frenos' => [30000, 24],
            'correa' => [120000, 120],
            'neumaticos' => [45000, 60],
            'bateria' => [60000, 48],
            'liquidos' => [30000, 24],
        ],
        'diesel' => [
            'aceite' => [20000, 12],
            'filtros' => [30000, 24],
            'frenos' => [30000, 24],
            'correa' => [150000, 120],
            'neumaticos' => [45000, 48],
            'bateria' => [60000, 48],
            'liquidos' => [30000, 24],
        ],
        'hibrido' => [
            'aceite' => [15000, 12],
            'filtros' => [30000, 24],
            'frenos' => [40000, 24],
            'correa' => [120000, 120],
            'neumaticos' => [45000, 60],
            'bateria' => [80000, 60],
            'liquidos' => [30000, 24],
        ],
        'glp' => [
            'aceite' => [15000, 12],
            'filtros' => [30000, 24],
            'frenos' => [30000, 24],
            'correa' => [120000, 120],
            'neumaticos' => [45000, 60],
            'bateria' => [60000, 48],
            'liquidos' => [30000, 24],
        ],
        'electrico' => [
            'filtros' => [30000, 24],
            'frenos' => [40000, 24],
            'neumaticos' => [45000, 48],
            'bateria' => [80000, 60],
            'liquidos' => [60000, 48],
        ],
    ];

    private const MONTHS = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
        7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    public static function labelFor(MaintenanceInterval $item): string
    {
        if ($item->type === 'otra' && filled($item->name)) {
            return $item->name;
        }

        return self::TASK_LABELS[$item->type] ?? $item->type;
    }

    public static function entryTypeFor(MaintenanceInterval $item): string
    {
        return self::ENTRY_TYPES[$item->type] ?? $item->type;
    }

    public static function typicalFor(Vehicle $vehicle): array
    {
        $fuel = $vehicle->fuel_type instanceof FuelType
            ? $vehicle->fuel_type->value
            : (string) ($vehicle->fuel_type ?: 'gasolina');

        return self::TYPICAL[$fuel] ?? self::TYPICAL['gasolina'];
    }

    public static function entryMatches(MaintenanceEntry $entry, MaintenanceInterval $item): bool
    {
        if ($item->type === 'otra') {
            return $entry->type === 'otro'
                && filled($item->name)
                && Str::lower($entry->title) === Str::lower($item->name);
        }

        return $entry->type === self::entryTypeFor($item);
    }

    public static function latestEntry(Vehicle $vehicle, string $taskType, ?string $name = null): ?MaintenanceEntry
    {
        $query = $vehicle->maintenanceEntries();

        if ($taskType === 'otra') {
            $query->where('type', 'otro')->whereRaw('LOWER(title) = ?', [Str::lower($name ?? '')]);
        } else {
            $query->where('type', self::ENTRY_TYPES[$taskType] ?? $taskType);
        }

        return $query->orderByDesc('service_date')->orderByDesc('km_at_service')->orderByDesc('id')->first();
    }

    /**
     * @return array{km: ?int, date: ?string}
     */
    public static function nextDue(MaintenanceInterval $item, MaintenanceEntry $last): array
    {
        return [
            'km' => $item->interval_km ? $last->km_at_service + $item->interval_km : null,
            'date' => $item->interval_months
                ? $last->service_date->copy()->addMonthsNoOverflow($item->interval_months)->toDateString()
                : null,
        ];
    }

    public static function itemForEntry(Vehicle $vehicle, MaintenanceEntry $entry): ?MaintenanceInterval
    {
        return $vehicle->maintenancePlanItems()->get()
            ->first(fn (MaintenanceInterval $item) => self::entryMatches($entry, $item));
    }

    public static function forVehicle(Vehicle $vehicle, ?KmTimeline $timeline = null): array
    {
        $timeline ??= KmTimeline::for($vehicle);
        $items = $vehicle->maintenancePlanItems()->orderBy('id')->get();
        $entries = $vehicle->maintenanceEntries()
            ->orderByDesc('service_date')
            ->orderByDesc('km_at_service')
            ->orderByDesc('id')
            ->get(['id', 'type', 'title', 'km_at_service', 'service_date']);

        $perYear = $timeline->forecastPerYear();
        $latestReadingKm = $timeline->latestKm() ?? 0;
        $baseKm = max($vehicle->current_km, $latestReadingKm);
        $arrivalFor = self::arrivalResolver($perYear, $baseKm);

        $built = $items->map(function (MaintenanceInterval $item) use ($entries, $arrivalFor) {
            $last = $entries->first(fn (MaintenanceEntry $entry) => self::entryMatches($entry, $item));
            $next = $last ? self::nextDue($item, $last) : ['km' => null, 'date' => null];
            $arrival = $arrivalFor($next['km']);

            return [
                'id' => $item->id,
                'type' => $item->type,
                'name' => $item->name,
                'label' => self::labelFor($item),
                'entry_type' => self::entryTypeFor($item),
                'interval_km' => $item->interval_km,
                'interval_months' => $item->interval_months,
                'is_suggested' => (bool) $item->is_suggested,
                'has_data' => $last !== null,
                'last_km' => $last?->km_at_service,
                'last_date' => $last?->service_date->toDateString(),
                'next_km' => $next['km'],
                'next_date' => $next['date'],
                'expected_date' => $arrival?->toDateString(),
                'expected_label' => $arrival ? self::monthYear($arrival) : null,
            ];
        });

        $targetKm = $built->pluck('next_km')
            ->filter(fn (?int $km) => $km !== null && $km > $baseKm)
            ->min();
        $arrival = $arrivalFor($targetKm);

        return [
            'items' => $built->values()->all(),
            'forecast' => [
                'km_per_year' => $perYear,
                'base_km' => $baseKm,
                'target_km' => $targetKm,
                'arrival_date' => $arrival?->toDateString(),
                'arrival_label' => $arrival ? self::monthYear($arrival) : null,
            ],
            'task_types' => self::TASK_LABELS,
        ];
    }

    public static function monthYear(CarbonInterface $date): string
    {
        return self::MONTHS[$date->month].' de '.$date->year;
    }

    private static function arrivalResolver(?int $perYear, int $baseKm): \Closure
    {
        return function (?int $targetKm) use ($perYear, $baseKm): ?CarbonInterface {
            if (! $targetKm || ! $perYear || $perYear <= 0 || $targetKm <= $baseKm) {
                return null;
            }

            $days = (int) ceil(($targetKm - $baseKm) / $perYear * 365);

            return today()->addDays($days);
        };
    }
}
