<?php

namespace App\Modules\Vehicle\Actions;

use App\Models\User;
use App\Modules\Vehicle\Events\KmUpdated;
use App\Modules\Vehicle\Models\KmHistory;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class UpdateKmAction
{
    /**
     * Record a new kilometer entry and update the vehicle's current mileage.
     */
    public function execute(Vehicle $vehicle, array $data, ?User $author = null): KmHistory
    {
        $oldKm = $vehicle->current_km;

        $kmEntry = DB::transaction(function () use ($vehicle, $data, $author) {
            $kmEntry = $vehicle->kmHistory()->create([
                'created_by' => $author?->id,
                'km' => $data['km'],
                'recorded_at' => $data['recorded_at'],
                'source' => $data['source'] ?? 'manual',
                'notes' => $data['notes'] ?? null,
            ]);

            if ($data['km'] > $vehicle->current_km) {
                $vehicle->update(['current_km' => $data['km']]);
            }

            return $kmEntry;
        });

        if ($vehicle->current_km > $oldKm) {
            KmUpdated::dispatch($vehicle, $oldKm, $vehicle->current_km);
        }

        return $kmEntry;
    }
}
