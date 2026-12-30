<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Exceptions\VehicleLookupException;
use App\Modules\Vehicle\Http\Requests\VehicleLookupRequest;
use App\Modules\Vehicle\Services\NullVehicleDataLookup;
use App\Modules\Vehicle\Services\VehicleDataLookup;
use App\Modules\Vehicle\Support\TechnicalSheet;
use App\Modules\Vehicle\Support\VehicleDataOrigin;
use App\Modules\Vehicle\Support\VehicleFieldChecker;
use Illuminate\Http\JsonResponse;

class VehicleLookupController extends Controller
{
    private const RESPONSE_FIELDS = [
        ...VehicleDataOrigin::FIELDS,
        'transmission',
        'registration_date',
        ...TechnicalSheet::LOOKUP_FIELDS,
    ];

    public function __invoke(VehicleLookupRequest $request, VehicleDataLookup $lookup, VehicleFieldChecker $checker): JsonResponse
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
        $results = $checker->check($checker->canonicalFromLookup($fields, $data));
        $issues = array_filter($results, fn (array $result) => $result['estado'] !== VehicleFieldChecker::OK);

        if ($issues !== []) {
            $fields['campos'] = $issues;
        }

        return response()->json($fields);
    }
}
