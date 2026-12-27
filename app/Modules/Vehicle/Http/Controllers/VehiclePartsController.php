<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Http\Requests\UpdateVehiclePartsRequest;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\VehicleParts;
use Illuminate\Http\RedirectResponse;

class VehiclePartsController extends Controller
{
    public function update(UpdateVehiclePartsRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->parts = VehicleParts::normalize($request->validated());
        $vehicle->save();

        return back()->with('success', 'Piezas y medidas guardadas.');
    }
}
