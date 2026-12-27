<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Actions\InviteVehicleMemberAction;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VehicleMemberController extends Controller
{
    public function store(Request $request, Vehicle $vehicle, InviteVehicleMemberAction $action): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $action->execute($vehicle, $request->user());

        return back()->with('success', 'Enlace de invitación creado. Vale 7 días y solo se puede usar una vez.');
    }

    public function destroy(Vehicle $vehicle, VehicleMember $member): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        abort_unless($member->vehicle_id === $vehicle->id, 404);

        $member->delete();

        return back()->with('success', $member->isAccepted() ? 'Acceso retirado.' : 'Invitación revocada.');
    }
}
