<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Http\Requests\EngineSearchRequest;
use App\Modules\Vehicle\Services\CarDataService;
use App\Modules\Vehicle\Services\EngineCatalogService;
use Illuminate\Http\JsonResponse;

class VehicleApiController extends Controller
{
    public function __construct(
        private CarDataService $carDataService,
        private EngineCatalogService $engineCatalogService
    ) {}

    public function getBrands(): JsonResponse
    {
        return response()->json($this->carDataService->getBrands());
    }

    public function getModels(string $brand): JsonResponse
    {
        return response()->json($this->carDataService->getModels($brand));
    }

    public function getEngines(EngineSearchRequest $request): JsonResponse
    {
        $data = $request->validated();

        return response()->json($this->engineCatalogService->search(
            $data['brand'],
            $data['model'],
            isset($data['year']) ? (int) $data['year'] : null,
            $data['fuel'] ?? null,
        ));
    }

    public function getVersions(string $brand, string $model): JsonResponse
    {
        return response()->json($this->carDataService->getVersions($brand, $model));
    }

    public function decodeVin(string $vin): JsonResponse
    {
        $data = $this->carDataService->decodeVin($vin);

        if (! $data) {
            return response()->json(['error' => 'No se pudo decodificar el VIN'], 400);
        }

        return response()->json($data);
    }
}
