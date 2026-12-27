<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Maintenance\Actions\SaveIssueAction;
use App\Modules\Maintenance\Actions\SaveMaintenanceEntryAction;
use App\Modules\Vehicle\Actions\UpdateKmAction;
use App\Modules\Vehicle\Http\Requests\SaveSharedIssueRequest;
use App\Modules\Vehicle\Http\Requests\SaveSharedMaintenanceRequest;
use App\Modules\Vehicle\Http\Requests\StoreSharedKmRequest;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\VehicleSharing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ficha limitada del coche para quien lo comparte y sus tres acciones permitidas.
 */
class SharedVehicleController extends Controller
{
    public function show(Request $request, Vehicle $vehicle): Response
    {
        $this->ensureMember($request, $vehicle);

        return Inertia::render('Vehicle/Shared/Show', VehicleSharing::guestVehicle($vehicle));
    }

    public function storeKm(StoreSharedKmRequest $request, Vehicle $vehicle, UpdateKmAction $action): RedirectResponse
    {
        $action->execute($vehicle, $request->validated());

        return back()->with('success', 'Kilómetros guardados.');
    }

    public function storeMaintenance(SaveSharedMaintenanceRequest $request, Vehicle $vehicle, SaveMaintenanceEntryAction $action): RedirectResponse
    {
        $data = Arr::only($request->validated(), [
            'type', 'title', 'description', 'km_at_service', 'service_date', 'cost',
        ]);

        $action->execute($vehicle, $data, null);

        return back()->with('success', 'Mantenimiento guardado.');
    }

    public function storeIssue(SaveSharedIssueRequest $request, Vehicle $vehicle, SaveIssueAction $action): RedirectResponse
    {
        $data = Arr::only($request->validated(), ['title', 'description', 'reported_date', 'km']);

        $action->execute($vehicle, $data, null);

        return back()->with('success', 'Avería apuntada.');
    }

    public function leave(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->ensureMember($request, $vehicle);

        $vehicle->members()
            ->accepted()
            ->where('user_id', $request->user()->id)
            ->delete();

        return redirect()->route('vehicles.index')->with('success', 'Ya no compartes este coche.');
    }

    private function ensureMember(Request $request, Vehicle $vehicle): void
    {
        abort_unless(VehicleSharing::isMember($vehicle, $request->user()), 403);
    }
}
