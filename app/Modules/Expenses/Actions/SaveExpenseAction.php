<?php

namespace App\Modules\Expenses\Actions;

use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Vehicle\Actions\SyncCurrentKmAction;
use App\Modules\Vehicle\Events\KmUpdated;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmTimeline;

class SaveExpenseAction
{
    public function __construct(private SyncCurrentKmAction $syncKm) {}

    /**
     * Guarda el gasto y, si trae kilómetros, los cuenta como una lectura más del coche.
     */
    public function execute(Vehicle $vehicle, array $data, ?VehicleExpense $expense = null): VehicleExpense
    {
        $oldKm = $vehicle->current_km;
        $previousKm = $expense?->km;

        $expense ??= $vehicle->expenses()->make();
        $expense->fill($data)->save();

        if ($previousKm !== null && $previousKm !== $expense->km) {
            $this->syncKm->execute($vehicle, $previousKm);
        }

        $km = $expense->km;

        if ($km !== null
            && $km > $vehicle->current_km
            && ! KmTimeline::for($vehicle)->hasHigherReadingAfter($expense->spent_at->toDateString(), $km)) {
            $vehicle->update(['current_km' => $km]);
            KmUpdated::dispatch($vehicle, $oldKm, $vehicle->current_km);
        }

        return $expense;
    }
}
