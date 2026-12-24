<?php

namespace App\Http\Controllers;

use App\Services\VehicleDatasetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleDatabaseController extends Controller
{
    private VehicleDatasetService $datasetService;

    public function __construct(VehicleDatasetService $datasetService)
    {
        $this->datasetService = $datasetService;
    }

    /**
     * Get all available brands
     */
    public function getBrands(): JsonResponse
    {
        $brands = $this->datasetService->getBrands();

        return response()->json($brands);
    }

    /**
     * Get all models for a specific brand
     */
    public function getModels(string $brand): JsonResponse
    {
        $models = $this->datasetService->getModels($brand);

        if (empty($models)) {
            return response()->json(['error' => 'Brand not found'], 404);
        }

        return response()->json($models);
    }

    /**
     * Get generations for a specific model
     */
    public function getGenerations(string $brand, string $model): JsonResponse
    {
        $generations = $this->datasetService->getGenerations($brand, $model);

        if (empty($generations)) {
            return response()->json(['error' => 'Model not found'], 404);
        }

        return response()->json($generations);
    }

    /**
     * Get engines for a specific model and generation
     */
    public function getEngines(string $brand, string $model, string $generation): JsonResponse
    {
        $engines = $this->datasetService->getEngines($brand, $model, $generation);

        return response()->json($engines);
    }

    /**
     * Get trim levels for a specific model and generation
     */
    public function getTrims(string $brand, string $model, string $generation): JsonResponse
    {
        $trims = $this->datasetService->getTrims($brand, $model, $generation);

        return response()->json($trims);
    }

    /**
     * Get type codes for a specific model and generation
     */
    public function getTypeCodes(string $brand, string $model, string $generation): JsonResponse
    {
        $db = $this->datasetService->getDatabase();

        if (!isset($db[$brand][$model])) {
            return response()->json(['error' => 'Model not found'], 404);
        }

        $typeCodes = $this->datasetService->getTypeCodes($model, $generation);

        return response()->json($typeCodes);
    }

    /**
     * Validate engine data
     */
    public function validateEngine(string $brand, string $model, Request $request): JsonResponse
    {
        $displacement = $request->input('displacement');
        $fuelType = $request->input('fuel_type');

        $validation = $this->datasetService->validateEngine($brand, $model, $displacement, $fuelType);

        return response()->json($validation);
    }

    /**
     * Get comprehensive model data
     */
    public function getModelData(string $brand, string $model): JsonResponse
    {
        $modelData = $this->datasetService->getVehicleData($brand, $model);

        if (empty($modelData)) {
            return response()->json(['error' => 'Model not found'], 404);
        }

        return response()->json($modelData);
    }

    /**
     * Get manuals and maintenance data for a model
     */
    public function getManuals(string $brand, string $model): JsonResponse
    {
        $manuals = $this->datasetService->getManuals($brand, $model);

        if (empty($manuals)) {
            return response()->json(['error' => 'Manuals not found'], 404);
        }

        return response()->json($manuals);
    }

    /**
     * Get all common trim levels for a brand
     */
    public function getCommonTrims(string $brand): JsonResponse
    {
        $trims = $this->datasetService->getCommonTrims($brand);

        return response()->json($trims);
    }

    /**
     * Search engines across all models
     */
    public function searchEngines(string $brand, string $model, Request $request): JsonResponse
    {
        $query = $request->input('q', '');
        $results = $this->datasetService->searchEngines($brand, $model, $query);

        return response()->json($results);
    }

    /**
     * Get database info
     */
    public function getDatabaseInfo(): JsonResponse
    {
        $db = $this->datasetService->getDatabase();

        $info = [
            'total_brands' => count($db),
            'brands' => array_keys($db),
            'total_models' => 0,
            'total_generations' => 0,
            'total_engines' => 0,
        ];

        foreach ($db as $brandData) {
            $info['total_models'] += count($brandData);
            foreach ($brandData as $modelData) {
                $info['total_generations'] += count($modelData['generations'] ?? []);
                foreach ($modelData['generations'] as $gen) {
                    $info['total_engines'] += count($gen['engines'] ?? []);
                }
            }
        }

        return response()->json($info);
    }
}
