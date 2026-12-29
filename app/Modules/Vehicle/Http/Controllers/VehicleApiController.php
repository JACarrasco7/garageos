<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Vehicle\Http\Requests\EngineSearchRequest;
use App\Modules\Vehicle\Http\Requests\VehicleModelsRequest;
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

    public function getModels(string $brand, VehicleModelsRequest $request): JsonResponse
    {
        $models = $this->carDataService->getModels($brand);
        $year = $request->validated('year');

        if ($year !== null) {
            $allowed = $this->engineCatalogService->filterModelsForYear($brand, (int) $year, array_column($models, 'name'));
            $models = array_values(array_filter($models, fn (array $model) => in_array($model['name'], $allowed, true)));
        }

        return response()->json($models);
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
