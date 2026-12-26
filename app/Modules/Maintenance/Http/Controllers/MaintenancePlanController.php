<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\DeleteMaintenancePlanItemAction;
use App\Modules\Maintenance\Actions\ProposeMaintenancePlanAction;
use App\Modules\Maintenance\Actions\SaveMaintenancePlanItemAction;
use App\Modules\Maintenance\Http\Requests\SaveMaintenancePlanItemRequest;
use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MaintenancePlanController extends Controller
{
    public function propose(Request $request, Vehicle $vehicle, ProposeMaintenancePlanAction $action): RedirectResponse
    {
        $this->authorize('update', $vehicle);

        $created = $action->execute($vehicle);

        return back()->with('success', match (true) {
            $created === 0 => 'Ya tienes todas las tareas del plan.',
            $created === 1 => 'Añadida 1 tarea orientativa. Revísala y confírmala.',
            default => "Añadidas {$created} tareas orientativas. Revísalas y confírmalas.",
        });
    }

    public function store(SaveMaintenancePlanItemRequest $request, Vehicle $vehicle, SaveMaintenancePlanItemAction $action): RedirectResponse
    {
        $this->authorize('update', $vehicle);
        $action->execute($vehicle, $request->validated());

        return back()->with('success', 'Tarea añadida al plan.');
    }

    public function update(SaveMaintenancePlanItemRequest $request, Vehicle $vehicle, MaintenanceInterval $interval, SaveMaintenancePlanItemAction $action): RedirectResponse
    {
        $this->authorize('update', $vehicle);
        $this->ensureItem($vehicle, $interval);
        $action->execute($vehicle, $request->validated(), $interval);

        return back()->with('success', 'Tarea del plan guardada.');
    }

    public function confirm(Request $request, Vehicle $vehicle, MaintenanceInterval $interval, SaveMaintenancePlanItemAction $action): RedirectResponse
    {
        $this->authorize('update', $vehicle);
        $this->ensureItem($vehicle, $interval);
        $action->confirm($interval);

        return back()->with('success', 'Tarea confirmada.');
    }

    public function destroy(Request $request, Vehicle $vehicle, MaintenanceInterval $interval, DeleteMaintenancePlanItemAction $action): RedirectResponse
    {
        $this->authorize('update', $vehicle);
        $this->ensureItem($vehicle, $interval);
        $action->execute($interval);

        return back()->with('success', 'Tarea quitada del plan.');
    }

    private function ensureItem(Vehicle $vehicle, MaintenanceInterval $interval): void
    {
        abort_unless($interval->vehicle_id !== null && $interval->vehicle_id === $vehicle->id, 404);
    }
}
