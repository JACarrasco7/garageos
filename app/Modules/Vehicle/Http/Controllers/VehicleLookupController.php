<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Exceptions\VehicleLookupException;
use App\Modules\Vehicle\Http\Requests\VehicleLookupRequest;
use App\Modules\Vehicle\Services\NullVehicleDataLookup;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use App\Modules\Vehicle\Support\TechnicalSheet;
use App\Modules\Vehicle\Support\VehicleDataOrigin;
use Illuminate\Http\JsonResponse;

class VehicleLookupController extends Controller
{
    private const RESPONSE_FIELDS = [
        ...VehicleDataOrigin::FIELDS,
        'transmission',
        'registration_date',
        ...TechnicalSheet::LOOKUP_FIELDS,
    ];

    public function __invoke(VehicleLookupRequest $request, VehicleDataLookup $lookup): JsonResponse
    {
        if ($lookup instanceof NullVehicleDataLookup) {
            return response()->json(['message' => 'La consulta de datos no está disponible.'], 404);
        }

        $data = $request->validated();

        try {
            $found = $lookup->lookup($data['plate'] ?? null, $data['vin'] ?? null);
        } catch (VehicleLookupException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->status);
        }

        if ($found === null) {
            return response()->json(['message' => 'No hemos encontrado datos para ese coche.'], 404);
        }

        $fields = array_intersect_key($found, array_flip(self::RESPONSE_FIELDS));

        return response()->json($fields);
    }
}
