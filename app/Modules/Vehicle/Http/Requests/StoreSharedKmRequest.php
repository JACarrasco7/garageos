<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Support\VehicleSharing;

class StoreSharedKmRequest extends StoreKmRequest
{
    public function authorize(): bool
    {
        return (bool) VehicleSharing::accessFor($this->route('vehicle'), $this->user())?->can('update_km');
    }
}
