<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Http\Requests\UpdateVehicleSpecsRequest;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;

class VehicleSpecsController extends Controller
{
    public function update(UpdateVehicleSpecsRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validated();

        if ($data === []) {
            return back();
        }

        $vehicle->specs()->updateOrCreate([], $data);

        return back()->with('success', 'Ficha técnica guardada.');
    }
}
