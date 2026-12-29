<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Http\Requests\VehicleLookupRequest;
use App\Modules\Vehicle\Services\NullVehicleDataLookup;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use App\Modules\Vehicle\Support\VehicleDataOrigin;
use Illuminate\Http\JsonResponse;

class VehicleLookupController extends Controller
{
    public function __invoke(VehicleLookupRequest $request, VehicleDataLookup $lookup): JsonResponse
    {
        if ($lookup instanceof NullVehicleDataLookup) {
            return response()->json(['message' => 'La consulta de datos no está disponible.'], 404);
        }

        $data = $request->validated();
        $found = $lookup->lookup($data['plate'] ?? null, $data['vin'] ?? null);

        if ($found === null) {
            return response()->json(['message' => 'No hemos encontrado datos para ese coche.'], 404);
        }

        $fields = array_intersect_key($found, array_flip(VehicleDataOrigin::FIELDS));

        return response()->json($fields);
    }
}
