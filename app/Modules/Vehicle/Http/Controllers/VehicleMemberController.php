<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\VehicleInviteMail;
use App\Models\User;
use App\Modules\Vehicle\Actions\InviteVehicleMemberAction;
use App\Modules\Vehicle\Http\Requests\SaveVehicleMemberPermissionsRequest;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Support\SharePermissions;
use App\Support\MailDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class VehicleMemberController extends Controller
{
    public function store(SaveVehicleMemberPermissionsRequest $request, Vehicle $vehicle, InviteVehicleMemberAction $action): RedirectResponse
    {
        Gate::authorize('update', $vehicle->garage);

        $permissions = SharePermissions::forMember($request->validated());
        $member = $action->execute($vehicle, $request->user(), $permissions);

        $emailSent = $this->sendInviteEmail($member, (string) ($request->validated('email') ?? ''));

        if (! $emailSent) {
            return back()->with('error', MailDelivery::FAILURE_MESSAGE);
        }

        return back()->with('success', 'Enlace de invitación creado. Vale 7 días y solo se puede usar una vez.');
    }

    /**
     * Si el correo es de alguien con cuenta en GarageOS, se le avisa según sus preferencias.
     * No se dice si ese correo tiene cuenta o no.
     */
    private function sendInviteEmail(VehicleMember $member, string $email): bool
    {
        if (trim($email) === '') {
            return true;
        }

        $invitee = User::whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->first();

        if ($invitee === null || $invitee->id === $member->invited_by || ! $invitee->wantsEmail('invitacion')) {
            return true;
        }

        $member->loadMissing(['vehicle', 'inviter']);

        return MailDelivery::attempt(
            fn () => Mail::to($invitee->email)->send(new VehicleInviteMail($invitee, $member)),
            VehicleInviteMail::class,
        );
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
