<?php

namespace App\Modules\Maintenance\Actions;

use App\Models\User;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Vehicle\Models\Vehicle;

class CreateWorkshopQuoteAction
{
    /**
     * Guarda una foto de lo que el cliente acepta compartir: matrícula y bastidor solo si lo marca.
     */
    public function execute(User $user, Workshop $workshop, Vehicle $vehicle, array $data): WorkshopQuote
    {
        $vehicle->loadMissing('specs');

        return $workshop->quotes()->create([
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'work_type' => $data['work_type'],
            'message' => $data['message'],
            'vehicle_brand' => $vehicle->brand,
            'vehicle_model' => $vehicle->model,
            'vehicle_year' => $vehicle->year,
            'vehicle_fuel_type' => $vehicle->fuel_type?->value,
            'vehicle_engine_cc' => $vehicle->specs?->engine_cc,
            'vehicle_power_hp' => $vehicle->specs?->power_hp,
            'vehicle_km' => $vehicle->current_km,
            'plate' => ! empty($data['share_plate']) ? $vehicle->plate : null,
            'vin' => ! empty($data['share_vin']) ? $vehicle->vin : null,
            'status' => WorkshopQuote::STATUS_PENDING,
        ]);
    }
}
