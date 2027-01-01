<?php

namespace App\Support;

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Lo que se enseña al entrar: qué toca, los coches y, si es nuevo, por dónde empezar.
 */
class HomeSummary
{
    /** Con los km parados más de este tiempo, los avisos por kilómetros llegan tarde. */
    private const KM_STALE_DAYS = 45;

    public static function for(User $user): array
    {
        $vehicles = Vehicle::whereHas('garage', fn (Builder $query) => $query->where('user_id', $user->id))
            ->active()
            ->with([
                'photos',
                'maintenancePlanItems' => fn ($query) => $query->where('type', 'aceite'),
                'maintenanceEntries' => fn ($query) => $query
                    ->where('type', 'aceite')
                    ->orderByDesc('service_date')
                    ->orderByDesc('km_at_service')
                    ->orderByDesc('id'),
            ])
            ->withMax('kmHistory', 'recorded_at')
            ->withMax(['maintenanceEntries as maintenance_entries_max_service_date' => fn ($query) => $query->whereNotNull('km_at_service')], 'service_date')
            ->withMax(['expenses as expenses_max_spent_at' => fn ($query) => $query->whereNotNull('km')], 'spent_at')
            ->latest('updated_at')
            ->get();

        return [
            'vehicles' => $vehicles->map(fn (Vehicle $vehicle) => [
                ...$vehicle->only(['id', 'plate', 'brand', 'model', 'year', 'current_km']),
                'photo' => $vehicle->coverUrl(),
                'km_stale' => self::kmAreStale($vehicle),
                'oil' => self::oilInterval($vehicle),
            ]),
            'due' => self::due($user),
            'firstSteps' => self::firstSteps($vehicles),
        ];
    }

    /**
     * El mismo tramo de aceite que enseña la ficha: del último cambio al próximo.
     *
     * @return array{lastKm: int, nextKm: int}|null
     */
    private static function oilInterval(Vehicle $vehicle): ?array
    {
        $item = $vehicle->maintenancePlanItems->firstWhere('type', 'aceite');
        $last = $vehicle->maintenanceEntries->first();

        if (! $item || ! $item->interval_km || ! $last || $last->km_at_service === null) {
            return null;
        }

        return [
            'lastKm' => $last->km_at_service,
            'nextKm' => $last->km_at_service + $item->interval_km,
        ];
    }

    private static function kmAreStale(Vehicle $vehicle): bool
    {
        $last = max(
            (string) $vehicle->km_history_max_recorded_at,
            (string) $vehicle->maintenance_entries_max_service_date,
            (string) $vehicle->expenses_max_spent_at,
        );

        return $last === '' || now()->subDays(self::KM_STALE_DAYS)->gt($last);
    }

    /**
     * Solo lo que toca ahora: dentro del margen de aviso o ya vencido, lo vencido primero.
     */
    private static function due(User $user): Collection
    {
        return $user->alertRules()->with('vehicle')->active()->configured()->get()
            ->filter(fn (AlertRule $rule) => $rule->vehicle->is_active && $rule->stage() !== null)
            ->sortBy(fn (AlertRule $rule) => $rule->stage() === AlertRule::STAGE_OVERDUE ? 0 : 1)
            ->map(fn (AlertRule $rule) => [
                'id' => $rule->id,
                'vehicle_id' => $rule->vehicle_id,
                'title' => $rule->title(),
                'body' => $rule->message(),
                'overdue' => $rule->stage() === AlertRule::STAGE_OVERDUE,
            ])
            ->values();
    }

    /**
     * Null cuando ya se han dado todos.
     *
     * @param  Collection<int, Vehicle>  $vehicles
     */
    private static function firstSteps(Collection $vehicles): ?array
    {
        $ids = $vehicles->pluck('id');
        $steps = [
            'vehicle' => $ids->isNotEmpty(),
            'maintenance' => MaintenanceEntry::whereIn('vehicle_id', $ids)->exists(),
            'share' => $vehicles->contains('share_history', true),
        ];

        return in_array(false, $steps, true) ? ['done' => $steps, 'vehicle_id' => $ids->first()] : null;
    }
}
