<?php

namespace App\Modules\Maintenance\Actions;

use App\Mail\WorkshopClaimResolvedMail;
use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use App\Support\MailQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResolveWorkshopClaimAction
{
    /**
     * Al aprobar, la ficha pasa al reclamante y se cierran las demás reclamaciones pendientes.
     */
    public function approve(WorkshopClaim $claim, User $admin): WorkshopClaim
    {
        return DB::transaction(function () use ($claim, $admin) {
            $claim = $this->pending($claim);
            $workshop = Workshop::whereKey($claim->workshop_id)->lockForUpdate()->firstOrFail();

            if (! $workshop->isUnowned()) {
                throw ValidationException::withMessages(['claim' => 'Esa ficha ya tiene dueño.']);
            }

            if (Workshop::where('user_id', $claim->user_id)->exists()) {
                throw ValidationException::withMessages(['claim' => 'Ese usuario ya gestiona otro taller.']);
            }

            $workshop->update(['user_id' => $claim->user_id]);
            $claim->update([
                'status' => WorkshopClaim::STATUS_APPROVED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            WorkshopClaim::pending()
                ->where('workshop_id', $workshop->id)
                ->where('id', '!=', $claim->id)
                ->get()
                ->each(fn (WorkshopClaim $other) => $this->reject($other, $admin));

            $this->notify(
                $claim,
                "Ya gestionas {$workshop->name}",
                'Ya puedes responder las opiniones y confirmar trabajos de tu taller.',
                route('workshops.mine', [], false),
            );

            return $claim;
        });
    }

    public function reject(WorkshopClaim $claim, User $admin): WorkshopClaim
    {
        return DB::transaction(function () use ($claim, $admin) {
            $claim = $this->pending($claim);
            $workshop = $claim->workshop;

            $claim->update([
                'status' => WorkshopClaim::STATUS_REJECTED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $this->notify(
                $claim,
                "No hemos aprobado tu reclamación de {$workshop->name}",
                'Si crees que es un error, vuelve a reclamar la ficha con más datos.',
                route('workshops.public.show', $workshop, false),
            );

            return $claim;
        });
    }

    private function pending(WorkshopClaim $claim): WorkshopClaim
    {
        return WorkshopClaim::pending()->lockForUpdate()->find($claim->id)
            ?? throw ValidationException::withMessages(['claim' => 'Esa reclamación ya está resuelta.']);
    }

    private function notify(WorkshopClaim $claim, string $title, string $body, string $url): void
    {
        Notification::create([
            'user_id' => $claim->user_id,
            'type' => 'taller',
            'title' => $title,
            'body' => $body,
            'channel' => 'in_app',
            'data' => ['url' => $url],
        ]);

        $claimant = $claim->user;

        if ($claimant !== null) {
            MailQueue::dispatch(
                (string) $claimant->email,
                new WorkshopClaimResolvedMail($claimant, $title, $body, url($url)),
                'claim-resolved:'.$claim->id,
            );
        }
    }
}
