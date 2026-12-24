<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class VehicleDatasetService
{
    private EnhancedVehicleDatabase $enhancedDb;
    private ScraperAPIService $scraperApi;
    private WikipediaVehicleScraper $wikiScraper;

    public function __construct(
        EnhancedVehicleDatabase $enhancedDb,
        ScraperAPIService $scraperApi,
        WikipediaVehicleScraper $wikiScraper
    ) {
        $this->enhancedDb = $enhancedDb;
        $this->scraperApi = $scraperApi;
        $this->wikiScraper = $wikiScraper;
    }

    /**
     * Get vehicle data - uses curated data first, falls back to scraping
     */
    public function getVehicleData(string $brand, string $model): array
    {
        $cacheKey = "vehicle_data_{$brand}_{$model}";

        return Cache::remember($cacheKey, config('vehicle-database.cache.ttl_hours', 168) * 3600, function () use ($brand, $model) {
            // Try curated database first
            $curatedData = $this->enhancedDb->getModelData($brand, $model);

            if ($curatedData) {
                return $curatedData;
            }

            // Fall back to scraping if available
            if ($this->scraperApi->isAvailable()) {
                return $this->scrapeAndCache($brand, $model);
            }

            return [];
        });
    }

    /**
     * Get engine data for specific model and generation
     */
    public function getEngines(string $brand, string $model, string $generation): array
    {
        $cacheKey = "engines_{$brand}_{$model}_{$generation}";

        return Cache::remember($cacheKey, 86400, function () use ($brand, $model, $generation) {
            // Try curated database
            $curatedEngines = $this->enhancedDb->searchEngines($model, $generation);

            if (!empty($curatedEngines)) {
                return $curatedEngines;
            }

            // Fall back to scraping
            return $this->scrapeEngines($brand, $model, $generation);
        });
    }

    /**
     * Get trim levels for specific model and generation
     */
    public function getTrims(string $brand, string $model, string $generation): array
    {
        $cacheKey = "trims_{$brand}_{$model}_{$generation}";

        return Cache::remember($cacheKey, 86400, function () use ($brand, $model, $generation) {
            // Try curated database
            $curatedTrims = $this->enhancedDb->getTrimLevels($model, $generation);

            if (!empty($curatedTrims)) {
                return $curatedTrims;
            }

            // Fall back to scraping
            return $this->scrapeTrims($brand, $model, $generation);
        });
    }

    /**
     * Validate engine combination for a specific model
     */
    public function validateEngine(string $brand, string $model, string $displacement, string $fuelType): array
    {
        $validation = [
            'valid' => true,
            'model' => $model,
            'displacement' => $displacement,
            'fuel_type' => $fuelType,
            'warnings' => [],
            'errors' => [],
        ];

        // Check curated validation rules
        $curatedValid = $this->enhancedDb->validateEngine($model, $displacement, $fuelType);

        if (!$curatedValid) {
            $validation['valid'] = false;
            $validation['errors'][] = "Combination not available for {$model}";
        }

        // Check year-specific restrictions
        $yearRestrictions = $this->checkYearRestrictions($brand, $model, $displacement, $fuelType);
        if (!empty($yearRestrictions)) {
            $validation['warnings'] = array_merge($validation['warnings'], $yearRestrictions);
        }

        return $validation;
    }

    /**
     * Scrape and cache data from Wikipedia
     */
    private function scrapeAndCache(string $brand, string $model): array
    {
        try {
            $wikiUrl = $this->buildWikipediaUrl($model);
            $html = $this->scraperApi->scrape($wikiUrl);

            // Parse the HTML and extract vehicle data
            $parsedData = $this->parseVehicleData($html, $model);

            // Cache the result
            $this->cacheVehicleData($brand, $model, $parsedData);

            return $parsedData;

        } catch (\Exception $e) {
            Log::error('Failed to scrape vehicle data', [
                'brand' => $brand,
                'model' => $model,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Build Wikipedia URL for a model
     */
    private function buildWikipediaUrl(string $model): string
    {
        $formattedModel = str_replace(' ', '_', $model);
        return "https://en.wikipedia.org/wiki/Volkswagen_{$formattedModel}";
    }

    /**
     * Parse vehicle data from HTML
     */
    private function parseVehicleData(string $html, string $model): array
    {
        // This would use DOM parsing to extract structured data
        // For now, return empty array - will be implemented with actual parsing
        return [
            'name' => $model,
            'generations' => [],
            'engines' => [],
            'trims' => [],
        ];
    }

    /**
     * Cache vehicle data
     */
    private function cacheVehicleData(string $brand, string $model, array $data): void
    {
        $cacheKey = "vehicle_data_{$brand}_{$model}";
        Cache::put($cacheKey, $data, config('vehicle-database.cache.ttl_hours', 168) * 3600);
    }

    /**
     * Check year-specific restrictions
     */
    private function checkYearRestrictions(string $brand, string $model, string $displacement, string $fuelType): array
    {
        $warnings = [];

        // Example: Check if engine was available in specific years
        $engineYearMap = [
            'Volkswagen' => [
                'Golf' => [
                    '1.9 TDI' => ['start_year' => 1997, 'end_year' => 2009],
                    '2.0 TDI' => ['start_year' => 2003, 'end_year' => 'present'],
                ],
            ],
        ];

        if (isset($engineYearMap[$brand][$model][$displacement . ' ' . $fuelType])) {
            $restriction = $engineYearMap[$brand][$model][$displacement . ' ' . $fuelType];
            $warnings[] = "Engine available from {$restriction['start_year']} to {$restriction['end_year']}";
        }

        return $warnings;
    }

    /**
     * Scrape engines from Wikipedia
     */
    private function scrapeEngines(string $brand, string $model, string $generation): array
    {
        // Implementation for scraping engines
        return [];
    }

    /**
     * Scrape trims from Wikipedia
     */
    private function scrapeTrims(string $brand, string $model, string $generation): array
    {
        // Implementation for scraping trims
        return [];
    }

    /**
     * Get all brands in the database
     */
    public function getBrands(): array
    {
        $db = $this->enhancedDb->getDatabase();
        return array_keys($db);
    }

    /**
     * Get all models for a brand
     */
    public function getModels(string $brand): array
    {
        $db = $this->enhancedDb->getDatabase();

        if (!isset($db[$brand])) {
            return [];
        }

        $models = [];
        foreach ($db[$brand] as $modelName => $modelData) {
            $models[] = [
                'id' => $modelName,
                'name' => $modelData['name'],
                'description' => $modelData['description'] ?? null,
            ];
        }

        return $models;
    }

    /**
     * Get all generations for a model
     */
    public function getGenerations(string $brand, string $model): array
    {
        $db = $this->enhancedDb->getDatabase();

        if (!isset($db[$brand][$model])) {
            return [];
        }

        $modelData = $db[$brand][$model];
        $generations = [];

        foreach ($modelData['generations'] as $gen) {
            $generations[] = [
                'id' => $gen['name'],
                'name' => $gen['name'],
                'also_known_as' => $gen['also_known_as'] ?? null,
                'years' => $gen['years'],
                'type_codes' => $gen['type_codes'] ?? [],
                'platforms' => $gen['platforms'] ?? [],
            ];
        }

        return $generations;
    }

    /**
     * Search for engines across all models
     */
    public function searchEngines(string $brand, string $model, string $query): array
    {
        $db = $this->enhancedDb->getDatabase();

        if (!isset($db[$brand][$model])) {
            return [];
        }

        $modelData = $db[$brand][$model];
        $results = [];

        foreach ($modelData['generations'] as $gen) {
            foreach ($gen['engines'] as $engine) {
                if (str_contains($engine['displacement'], $query) ||
                    str_contains($engine['fuel_type'], $query)) {
                    $results[] = array_merge($engine, [
                        'generation' => $gen['name'],
                    ]);
                }
            }
        }

        return $results;
    }

    /**
     * Get common trim levels across all models of a brand
     */
    public function getCommonTrims(string $brand): array
    {
        $db = $this->enhancedDb->getDatabase();

        if (!isset($db[$brand])) {
            return [];
        }

        $allTrims = [];
        foreach ($db[$brand] as $modelName => $modelData) {
            if (isset($modelData['common_trims'])) {
                $allTrims = array_merge($allTrims, $modelData['common_trims']);
            }

            foreach ($modelData['generations'] as $gen) {
                if (isset($gen['trims'])) {
                    $allTrims = array_merge($allTrims, $gen['trims']);
                }
            }
        }

        return array_unique($allTrims);
    }

    /**
     * Get manuals and maintenance data for a model
     */
    public function getManuals(string $brand, string $model): array
    {
        return $this->enhancedDb->getManualsData($brand, $model);
    }

    /**
     * Get database reference
     */
    public function getDatabase(): array
    {
        return $this->enhancedDb->getDatabase();
    }

    /**
     * Get type codes for model and generation
     */
    public function getTypeCodes(string $model, string $generation): array
    {
        return $this->enhancedDb->getTypeCodes($model, $generation);
    }
}
