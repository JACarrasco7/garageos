<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicle\Actions\AcceptVehicleInviteAction;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Support\VehicleSharing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VehicleInviteController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $member = VehicleMember::where('token', $token)
            ->with(['vehicle.garage', 'inviter:id,name'])
            ->first();

        $message = $this->unavailableMessage($member, $request->user());

        return Inertia::render('Vehicle/Shared/Invite', [
            'meta' => [
                'title' => 'Invitación a un coche compartido',
                'private' => true,
            ],
            'invite' => $message === null ? VehicleSharing::inviteSummary($member) : null,
            'message' => $message,
        ]);
    }

    public function accept(Request $request, string $token, AcceptVehicleInviteAction $action): RedirectResponse
    {
        $member = VehicleMember::where('token', $token)->with('vehicle.garage')->first();
        $message = $this->unavailableMessage($member, $request->user());

        if ($message === null) {
            try {
                $member = $action->execute($member, $request->user());

                return redirect()->route('shared.vehicles.show', $member->vehicle_id)
                    ->with('success', 'Ya puedes entrar en este coche.');
            } catch (ValidationException $e) {
                $message = $e->validator->errors()->first();
            }
        }

        return redirect()->route('shared.invites.show', $token)->with('error', $message);
    }

    private function unavailableMessage(?VehicleMember $member, User $user): ?string
    {
        return match (true) {
            ! $member => 'Este enlace ya no está disponible.',
            $member->isAccepted() => 'Este enlace ya se ha usado.',
            $member->isExpired() => 'Este enlace ha caducado.',
            $member->vehicle->garage->user_id === $user->id,
            $member->invited_by === $user->id => 'Este coche ya es tuyo.',
            default => null,
        };
    }
}
