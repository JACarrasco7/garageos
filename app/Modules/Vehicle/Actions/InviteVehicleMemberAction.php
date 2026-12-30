<?php

namespace App\Modules\Vehicle\Actions;

use App\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleMember;
use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteVehicleMemberAction
{
    /**
     * @param  array<string, bool>  $permissions
     */
    public function execute(Vehicle $vehicle, User $owner, array $permissions = []): VehicleMember
    {
        return DB::transaction(function () use ($vehicle, $owner, $permissions) {
            $accepted = $vehicle->members()->accepted()->count();
            $pending = $vehicle->members()
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->count();

            if ($accepted + $pending >= VehicleMember::MAX_MEMBERS) {
                throw ValidationException::withMessages([
                    'sharing' => 'Puedes compartir el coche con hasta '.VehicleMember::MAX_MEMBERS.' personas.',
                ]);
            }

            return $vehicle->members()->create([
                'invited_by' => $owner->id,
                'token' => Str::random(64),
                'expires_at' => now()->addDays(VehicleMember::DAYS_VALID),
                ...SharePermissions::toColumns(
                    $permissions ?: SharePermissions::MEMBER_PRESETS['mirar']
                ),
            ]);
        });
    }
}
