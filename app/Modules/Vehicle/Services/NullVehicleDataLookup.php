<?php

namespace App\Modules\Vehicle\Services;

class NullVehicleDataLookup implements VehicleDataLookup
{
    public function lookup(?string $plate, ?string $vin): ?array
    {
        return null;
    }
}
