<?php

namespace App\Modules\Expenses\Actions;

use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Vehicle\Actions\SyncCurrentKmAction;

class DeleteExpenseAction
{
    public function __construct(private SyncCurrentKmAction $syncKm) {}

    public function execute(VehicleExpense $expense): void
    {
        $vehicle = $expense->vehicle;
        $km = $expense->km;

        $expense->delete();

        if ($km !== null) {
            $this->syncKm->execute($vehicle, $km);
        }
    }
}
