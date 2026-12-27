<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Maintenance\Http\Requests\SaveMaintenanceRequest;
use App\Modules\Vehicle\Support\VehicleSharing;

class SaveSharedMaintenanceRequest extends SaveMaintenanceRequest
{
    public function authorize(): bool
    {
        return VehicleSharing::isMember($this->route('vehicle'), $this->user());
    }
}
