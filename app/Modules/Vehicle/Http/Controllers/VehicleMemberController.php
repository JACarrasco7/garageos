<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Actions\InviteVehicleMemberAction;
use App\Modules\Vehicle\Http\Requests\SaveVehicleMemberPermissionsRequest;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class VehicleMemberController extends Controller
{
    public function store(SaveVehicleMemberPermissionsRequest $request, Vehicle $vehicle, InviteVehicleMemberAction $action): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $permissions = SharePermissions::forMember($request->validated());
        $action->execute($vehicle, $request->user(), $permissions);

        return back()->with('success', 'Enlace de invitación creado. Vale 7 días y solo se puede usar una vez.');
    }

    public function update(SaveVehicleMemberPermissionsRequest $request, Vehicle $vehicle, VehicleMember $member): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        abort_unless($member->vehicle_id === $vehicle->id, 404);

        $permissions = SharePermissions::forMember($request->validated(), $member->permissions());
        $member->update(SharePermissions::toColumns($permissions));

        return back()->with('success', 'Permisos guardados.');
    }

    public function destroy(Vehicle $vehicle, VehicleMember $member): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        abort_unless($member->vehicle_id === $vehicle->id, 404);

        $member->delete();

        return back()->with('success', $member->isAccepted() ? 'Acceso retirado.' : 'Invitación revocada.');
    }
}
