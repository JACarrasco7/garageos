<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Alerts\Models\Notification;
use App\Modules\Maintenance\Models\MaintenanceEntry;
use Illuminate\Support\Facades\DB;

/**
 * El taller confirma que hizo el trabajo o dice que no es suyo, y avisa al dueño del coche.
 */
class ConfirmWorkshopJobAction
{
    public function execute(MaintenanceEntry $entry, bool $done): void
    {
        DB::transaction(function () use ($entry, $done) {
            $workshop = $entry->workshop;
            $ownerId = $entry->vehicle->garage?->user_id;

            $entry->forceFill($done
                ? ['is_verified' => true]
                : ['is_verified' => false, 'workshop_id' => null])->save();

            if ($workshop === null || $ownerId === null || $ownerId === $workshop->user_id) {
                return;
            }

            Notification::create([
                'user_id' => $ownerId,
                'type' => 'taller',
                'title' => $done ? "{$workshop->name} ha confirmado un trabajo" : "{$workshop->name} no reconoce un trabajo",
                'body' => $entry->title,
                'channel' => 'in_app',
                'data' => ['url' => route('maintenance.vehicle.index', $entry->vehicle_id, false)],
            ]);
        });
    }
}
