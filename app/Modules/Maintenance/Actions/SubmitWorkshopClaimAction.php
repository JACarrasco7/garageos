<?php

namespace App\Modules\Maintenance\Actions;

use App\Models\User;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitWorkshopClaimAction
{
    /**
     * Deja una reclamación pendiente de revisión: nada se aprueba solo.
     */
    public function execute(Workshop $workshop, User $user, array $data): WorkshopClaim
    {
        return DB::transaction(function () use ($workshop, $user, $data) {
            $workshop = Workshop::whereKey($workshop->id)->lockForUpdate()->firstOrFail();

            if (! $workshop->isUnowned()) {
                throw ValidationException::withMessages(['claim' => 'Esta ficha ya tiene dueño.']);
            }

            if ($user->workshop()->exists()) {
                throw ValidationException::withMessages(['claim' => 'Ya gestionas un taller.']);
            }

            if ($workshop->claims()->pending()->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['claim' => 'Ya tienes una reclamación pendiente para este taller.']);
            }

            return $workshop->claims()->create([
                'user_id' => $user->id,
                'message' => $data['message'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'status' => WorkshopClaim::STATUS_PENDING,
            ]);
        });
    }
}
