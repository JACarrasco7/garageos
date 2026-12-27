<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Maintenance\Http\Requests\SaveIssueRequest;
use App\Modules\Vehicle\Support\VehicleSharing;

class SaveSharedIssueRequest extends SaveIssueRequest
{
    public function authorize(): bool
    {
        return VehicleSharing::isMember($this->route('vehicle'), $this->user());
    }
}
