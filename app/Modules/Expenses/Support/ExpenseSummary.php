<?php

namespace App\Modules\Expenses\Support;

use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmTimeline;
use Illuminate\Support\Collection;

/**
 * Cuánto cuesta el coche: gastos sueltos más mantenimiento.
 */
class ExpenseSummary
{
    private const MIN_KM_FOR_RATIO = 1000;

    public static function for(Vehicle $vehicle, int $year): array
    {
        $expenses = $vehicle->expenses()->get();

        $rows = $expenses->toBase()
            ->map(fn (VehicleExpense $expense) => [
                'date' => $expense->spent_at, 'category' => $expense->category, 'amount' => (float) $expense->amount,
            ])
            ->concat($vehicle->maintenanceEntries()->whereNotNull('cost')->get()->toBase()->map(fn ($entry) => [
                'date' => $entry->service_date, 'category' => 'mantenimiento', 'amount' => (float) $entry->cost,
            ]));

        $ofYear = $rows->filter(fn (array $row) => $row['date']->year === $year);

        return [
            'year' => $year,
            'years' => $rows->map(fn (array $row) => $row['date']->year)->push(now()->year)->unique()->sortDesc()->values()->all(),
            'year_total' => round($ofYear->sum('amount'), 2),
            'total' => round($rows->sum('amount'), 2),
            'by_category' => $ofYear->groupBy('category')
                ->map(fn (Collection $group, string $category) => ['category' => $category, 'amount' => round($group->sum('amount'), 2)])
                ->sortByDesc('amount')->values()->all(),
            'by_month' => collect(range(1, 12))
                ->map(fn (int $month) => round($ofYear->filter(fn (array $row) => $row['date']->month === $month)->sum('amount'), 2))
                ->all(),
            'cost_per_km' => self::costPerKm($vehicle, $rows),
            'consumption' => self::consumption($expenses),
        ];
    }

    /**
     * Solo con los km recorridos mientras se apuntaban gastos, no con los que ya traía el coche.
     */
    private static function costPerKm(Vehicle $vehicle, Collection $rows): ?float
    {
        if ($rows->isEmpty()) {
            return null;
        }

        $since = $rows->min('date')->toDateString();
        $readings = KmTimeline::for($vehicle)->readings->where('consistent', true)->where('date', '>=', $since);
        $km = $readings->max('km') - $readings->min('km');

        return $km >= self::MIN_KM_FOR_RATIO ? round($rows->sum('amount') / $km, 2) : null;
    }

    /**
     * Litros a los 100 entre el primer y el último repostaje con km. Supone depósitos llenos.
     */
    private static function consumption(Collection $expenses): ?float
    {
        $refuels = $expenses
            ->filter(fn (VehicleExpense $expense) => $expense->category === 'combustible' && $expense->km && $expense->litres > 0)
            ->sortBy('km')
            ->values();

        $km = $refuels->max('km') - $refuels->min('km');

        return $refuels->count() >= 2 && $km > 0
            ? round($refuels->skip(1)->sum(fn (VehicleExpense $expense) => (float) $expense->litres) / $km * 100, 1)
            : null;
    }
}
