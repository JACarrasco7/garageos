<?php

namespace App\Modules\Vehicle\Actions;

use App\Models\User;
use App\Modules\Vehicle\Models\VehicleMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptVehicleInviteAction
{
    public function execute(VehicleMember $member, User $user): VehicleMember
    {
        return DB::transaction(function () use ($member, $user) {
            $member = VehicleMember::lockForUpdate()->with('vehicle.garage')->findOrFail($member->id);

            if ($member->accepted_at !== null) {
                throw ValidationException::withMessages(['invite' => 'Este enlace ya se ha usado.']);
            }

            if ($member->expires_at->isPast()) {
                throw ValidationException::withMessages(['invite' => 'Este enlace ha caducado.']);
            }

            if ($member->vehicle->garage->user_id === $user->id || $member->invited_by === $user->id) {
                throw ValidationException::withMessages(['invite' => 'Este coche ya es tuyo.']);
            }

            $alreadyMember = $member->vehicle->members()
                ->accepted()
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages(['invite' => 'Ya tienes acceso a este coche.']);
            }

            if ($member->vehicle->members()->accepted()->count() >= VehicleMember::MAX_MEMBERS) {
                throw ValidationException::withMessages([
                    'invite' => 'Este coche ya está compartido con el máximo de personas.',
                ]);
            }

            $member->update(['user_id' => $user->id, 'accepted_at' => now()]);

            return $member;
        });
    }
}
