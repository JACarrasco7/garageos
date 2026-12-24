<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WikipediaVehicleScraper
{
    private array $vehicleDatabase = [];
    private string $basePath = 'database/json/vehicle_database.json';
    private ScraperAPIService $scraperApi;

    public function __construct(ScraperAPIService $scraperApi)
    {
        $this->scraperApi = $scraperApi;
    }

    /**
     * Scrape vehicle data from Wikipedia and build the database
     */
    public function scrapeVolkswagen(): array
    {
        $this->vehicleDatabase = $this->loadExistingDatabase();

        $models = $this->getVolkswagenModels();

        foreach ($models as $model) {
            $this->scrapeModelData($model);
        }

        $this->enhanceWithRelations();
        $this->saveDatabase();

        return $this->vehicleDatabase;
    }

    /**
     * Load existing vehicle database
     */
    private function loadExistingDatabase(): array
    {
        $jsonPath = database_path('json/vehicle_database.json');

        if (file_exists($jsonPath)) {
            return json_decode(file_get_contents($jsonPath), true) ?? [];
        }

        return [];
    }

    /**
     * Save vehicle database to JSON file
     */
    private function saveDatabase(): void
    {
        $jsonPath = database_path('json/vehicle_database.json');
        $directory = dirname($jsonPath);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($jsonPath, json_encode($this->vehicleDatabase, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    /**
     * Get list of Volkswagen models from Wikipedia
     */
    private function getVolkswagenModels(): array
    {
        return [
            'Beetle',
            'Golf',
            'Polo',
            'Passat',
            'Tiguan',
            'Touareg',
            'Touran',
            'Sharan',
            'Scirocco',
            'Corrado',
            'Eos',
            'Jetta',
            'Vento',
            'Bora',
            'Atlas',
            'T-Roc',
            'Taos',
            'ID.3',
            'ID.4',
            'ID.5',
        ];
    }

    /**
     * Scrape data for a specific model
     */
    private function scrapeModelData(string $model): void
    {
        $wikiUrl = $this->buildWikipediaUrl($model);

        try {
            $html = $this->fetchHtml($wikiUrl);
            $modelData = $this->parseVehicleModelData($html, $model);

            if (!empty($modelData)) {
                $this->vehicleDatabase['Volkswagen'][$model] = $modelData;
                $this->logSuccess("Successfully scraped {$model}");
            }

        } catch (\Exception $e) {
            $this->logError("Error scraping {$model}: {$e->getMessage()}");
        }
    }

    /**
     * Fetch HTML from URL using ScraperAPI or fallback
     */
    private function fetchHtml(string $url): string
    {
        if ($this->scraperApi->isAvailable()) {
            $this->logInfo("Using ScraperAPI for {$url}");
            return $this->scraperApi->scrape($url);
        }

        $this->logInfo("Using direct request for {$url}");
        return $this->scraperApi->scrape($url);
    }

    private function logInfo(string $message): void
    {
        echo "ℹ️  {$message}" . PHP_EOL;
    }

    /**
     * Build Wikipedia URL for a vehicle model
     */
    private function buildWikipediaUrl(string $model): string
    {
        $formattedModel = str_replace(' ', '_', $model);

        return "https://en.wikipedia.org/wiki/Volkswagen_{$formattedModel}";
    }

    /**
     * Parse vehicle model data from Wikipedia HTML
     */
    private function parseVehicleModelData(string $html, string $modelName): array
    {
        $modelData = [
            'name' => $modelName,
            'generations' => [],
            'production_years' => [],
            'engines' => [],
            'trim_levels' => [],
            'type_codes' => [],
        ];

        // Extract generations and years from infobox
        $modelData['generations'] = $this->extractGenerations($html);
        $modelData['production_years'] = $this->extractProductionYears($html);
        $modelData['engines'] = $this->extractEngines($html, $modelName);
        $modelData['trim_levels'] = $this->extractTrimLevels($html);
        $modelData['type_codes'] = $this->extractTypeCodes($html);

        return $modelData;
    }

    /**
     * Extract generations from Wikipedia content
     */
    private function extractGenerations(string $html): array
    {
        $generations = [];

        // Look for generation headers like "First generation", "Mk5", "V"
        $generationPatterns = [
            '/(First|Second|Third|Fourth|Fifth|Sixth|Seventh|Eighth|Ninth|Tenth)\s+generation/i',
            '/Mk\s*\d+/i',
            '/Generation\s+[IVXLCDM]+/i',
            '/^\s*[IVXLCDM]+\s*(?:and)?\s*[IVXLCDM]*\s*generations?\s*$/im',
        ];

        foreach ($generationPatterns as $pattern) {
            if (preg_match_all($pattern, $html, $matches)) {
                $generations = array_merge($generations, $matches[0]);
            }
        }

        return array_unique($generations);
    }

    /**
     * Extract production years from infobox
     */
    private function extractProductionYears(string $html): array
    {
        $years = [];

        // Look for production dates in infobox
        if (preg_match('/Production\s*\|\s*(\d{4})[-–](?:present|(\d{4}))/i', $html, $matches)) {
            $years = [
                'start' => (int) $matches[1],
                'end' => isset($matches[2]) ? (int) $matches[2] : 'present',
            ];
        }

        return $years;
    }

    /**
     * Extract engine information with validation
     */
    private function extractEngines(string $html, string $modelName): array
    {
        $engines = [];

        // Common engine patterns
        $enginePatterns = [
            '/(\d+\.\d+)\s*(?:L|l|liter)?\s*([A-Za-z]+\s*[A-Za-z]*)\s*(\d+(?:\.\d+)?)?\s*(?:L|l|cc)?/i',
            '/(\d+\.\d+)\s*(?:TDI|TSI|MPI|FSI|TFSI)\s*(\d+(?:\.\d+)?)?\s*(?:L|l|cc)?/i',
            '/(\d+(?:\.\d+)?)\s*(?:cc|CC)\s*([A-Za-z]+\s*[A-Za-z]*)/i',
        ];

        foreach ($enginePatterns as $pattern) {
            if (preg_match_all($pattern, $html, $matches)) {
                for ($i = 0; $i < count($matches[0]); $i++) {
                    $displacement = $matches[1][$i];
                    $fuelType = $matches[2][$i] ?? null;
                    $power = $matches[3][$i] ?? null;

                    // Validate engine data
                    if ($this->isValidEngineForModel($modelName, $displacement, $fuelType)) {
                        $engines[] = [
                            'displacement' => $displacement,
                            'fuel_type' => $this->normalizeFuelType($fuelType),
                            'power' => $power,
                        ];
                    }
                }
            }
        }

        return $this->deduplicateEngines($engines);
    }

    /**
     * Validate engine data for specific model (prevents impossible combinations)
     */
    private function isValidEngineForModel(string $modelName, string $displacement, ?string $fuelType): bool
    {
        // Model-specific validation rules
        $modelRules = [
            'Corrado' => [
                'valid_engines' => ['1.8', '2.0', '2.8', '2.9'],
                'invalid_fuel_types' => ['1.9 TDI'], // Corrado never had 1.9 TDI
            ],
            'Beetle' => [
                'valid_engines' => ['1.2', '1.4', '1.6', '1.8', '2.0', '2.5'],
            ],
            'Polo' => [
                'max_displacement' => 2.0,
            ],
        ];

        // Check if model has specific rules
        foreach ($modelRules as $model => $rules) {
            if (Str::contains($modelName, $model)) {
                // Check valid engines
                if (isset($rules['valid_engines'])) {
                    $isValid = false;
                    foreach ($rules['valid_engines'] as $validEngine) {
                        if (Str::startsWith($displacement, $validEngine)) {
                            $isValid = true;
                            break;
                        }
                    }
                    if (!$isValid) return false;
                }

                // Check max displacement
                if (isset($rules['max_displacement']) && (float)$displacement > $rules['max_displacement']) {
                    return false;
                }

                // Check invalid fuel types
                if (isset($rules['invalid_fuel_types']) && $fuelType) {
                    foreach ($rules['invalid_fuel_types'] as $invalidFuel) {
                        if (Str::contains($fuelType, $invalidFuel, true)) {
                            return false;
                        }
                    }
                }
            }
        }

        // General validation rules
        $displacementFloat = (float)$displacement;

        // Valid displacement range
        if ($displacementFloat < 0.6 || $displacementFloat > 8.0) {
            return false;
        }

        return true;
    }

    /**
     * Normalize fuel type names
     */
    private function normalizeFuelType(?string $fuelType): ?string
    {
        if (!$fuelType) return null;

        $normalizations = [
            'TDI' => 'Diesel',
            'TSI' => 'Petrol',
            'MPI' => 'Petrol',
            'FSI' => 'Petrol',
            'TFSI' => 'Petrol',
            'Electric' => 'Electric',
            'Hybrid' => 'Hybrid',
        ];

        foreach ($normalizations as $key => $value) {
            if (Str::contains($fuelType, $key, true)) {
                return $value;
            }
        }

        return $fuelType;
    }

    /**
     * Remove duplicate engines
     */
    private function deduplicateEngines(array $engines): array
    {
        $unique = [];
        $seen = [];

        foreach ($engines as $engine) {
            $key = $engine['displacement'] . '|' . $engine['fuel_type'];
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $engine;
            }
        }

        return $unique;
    }

    /**
     * Extract trim levels (Trendline, GTI, R, etc.)
     */
    private function extractTrimLevels(string $html): array
    {
        $trims = [];

        // Common VW trim levels
        $trimPatterns = [
            '/(Trendline|Comfortline|Highline|Sportline|GTI|GTD|GTE|R|GT|TSI|TDI|R-Line|Life|Style|Match|Executive|Alltrack|4Motion|Cross|CrossTourer|BlueMotion|Up!)/i',
        ];

        foreach ($trimPatterns as $pattern) {
            if (preg_match_all($pattern, $html, $matches)) {
                $trims = array_merge($trims, $matches[1]);
            }
        }

        return array_unique(array_map('trim', $trims));
    }

    /**
     * Extract type codes (1K, 5K1, etc.)
     */
    private function extractTypeCodes(string $html): array
    {
        $typeCodes = [];

        // Type code patterns (VW uses codes like 1K, 5K1, 2A, etc.)
        $codePatterns = [
            '/Type\s+([A-Z0-9]+)/i',
            '/Chassis\s+code:\s*([A-Z0-9]+)/i',
            '/\b([A-Z]\d+[A-Z]?)\b/', // Matches patterns like 1K, 5K1, 2A, etc.
        ];

        foreach ($codePatterns as $pattern) {
            if (preg_match_all($pattern, $html, $matches)) {
                $typeCodes = array_merge($typeCodes, $matches[1]);
            }
        }

        // Filter to valid VW type codes
        $validCodes = array_filter($typeCodes, function($code) {
            return preg_match('/^[A-Z]\d+[A-Z]?$/', $code);
        });

        return array_unique($validCodes);
    }

    /**
     * Log error messages
     */
    private function logError(string $message): void
    {
        echo "❌ {$message}" . PHP_EOL;
    }

    /**
     * Log success messages
     */
    private function logSuccess(string $message): void
    {
        echo "✅ {$message}" . PHP_EOL;
    }

    /**
     * Get complete vehicle database
     */
    public function getVehicleDatabase(): array
    {
        if (empty($this->vehicleDatabase)) {
            $this->vehicleDatabase = $this->loadExistingDatabase();
        }

        return $this->vehicleDatabase;
    }

    /**
     * Get specific model data
     */
    public function getModelData(string $brand, string $model): ?array
    {
        $db = $this->getVehicleDatabase();

        return $db[$brand][$model] ?? null;
    }

    /**
     * Search for engines by displacement
     */
    public function searchEngines(string $brand, string $model, string $displacement): array
    {
        $modelData = $this->getModelData($brand, $model);

        if (!$modelData) {
            return [];
        }

        return array_filter($modelData['engines'], function($engine) use ($displacement) {
            return Str::startsWith($engine['displacement'], $displacement);
        });
    }

    /**
     * Get valid trim levels for model
     */
    public function getTrimLevels(string $brand, string $model): array
    {
        $modelData = $this->getModelData($brand, $model);

        return $modelData['trim_levels'] ?? [];
    }

    /**
     * Get type codes for model
     */
    public function getTypeCodes(string $brand, string $model): array
    {
        $modelData = $this->getModelData($brand, $model);

        return $modelData['type_codes'] ?? [];
    }

    /**
     * Enhance database with relations and validation
     */
    private function enhanceWithRelations(): void
    {
        if (!isset($this->vehicleDatabase['Volkswagen'])) {
            return;
        }

        foreach ($this->vehicleDatabase['Volkswagen'] as $modelName => &$modelData) {
            $modelData = $this->validateModelData($modelName, $modelData);
            $modelData = $this->addEngineGenerationMapping($modelName, $modelData);
            $modelData = $this->addTrimEngineCompatibility($modelName, $modelData);
            $modelData = $this->calculateProductionPeriods($modelName, $modelData);
        }
    }

    /**
     * Validate model data to ensure consistency
     */
    private function validateModelData(string $modelName, array $modelData): array
    {
        // Remove invalid engine combinations
        $modelData['engines'] = array_filter($modelData['engines'], function($engine) use ($modelName) {
            return $this->isValidEngineForModel($modelName, $engine['displacement'], $engine['fuel_type']);
        });

        // Remove duplicates
        $modelData['engines'] = array_values($modelData['engines']);
        $modelData['trim_levels'] = array_values(array_unique($modelData['trim_levels']));
        $modelData['type_codes'] = array_values(array_unique($modelData['type_codes']));

        return $modelData;
    }

    /**
     * Add engine to generation mapping
     */
    private function addEngineGenerationMapping(string $modelName, array $modelData): array
    {
        $modelData['engines_by_generation'] = [];

        // Map common engines to generations based on production years
        $generations = $this->getGenerationMapping($modelName);

        foreach ($modelData['engines'] as $engine) {
            $generation = $this->findGenerationForEngine($modelName, $engine, $generations);

            if ($generation) {
                if (!isset($modelData['engines_by_generation'][$generation])) {
                    $modelData['engines_by_generation'][$generation] = [];
                }
                $modelData['engines_by_generation'][$generation][] = $engine;
            }
        }

        return $modelData;
    }

    /**
     * Get generation mapping for specific models
     */
    private function getGenerationMapping(string $modelName): array
    {
        $mappings = [
            'Golf' => [
                'I' => ['start' => 1974, 'end' => 1983],
                'II' => ['start' => 1983, 'end' => 1992],
                'III' => ['start' => 1991, 'end' => 2002],
                'IV' => ['start' => 1997, 'end' => 2006],
                'V' => ['start' => 2003, 'end' => 2009],
                'VI' => ['start' => 2008, 'end' => 2013],
                'VII' => ['start' => 2012, 'end' => 2019],
                'VIII' => ['start' => 2019, 'end' => 'present'],
            ],
            'Polo' => [
                'I' => ['start' => 1975, 'end' => 1981],
                'II' => ['start' => 1981, 'end' => 1994],
                'III' => ['start' => 1994, 'end' => 2002],
                'IV' => ['start' => 2001, 'end' => 2009],
                'V' => ['start' => 2009, 'end' => 2017],
                'VI' => ['start' => 2017, 'end' => 'present'],
            ],
            'Passat' => [
                'B1' => ['start' => 1973, 'end' => 1980],
                'B2' => ['start' => 1980, 'end' => 1988],
                'B3' => ['start' => 1988, 'end' => 1993],
                'B4' => ['start' => 1993, 'end' => 1996],
                'B5' => ['start' => 1996, 'end' => 2005],
                'B6' => ['start' => 2005, 'end' => 2010],
                'B7' => ['start' => 2010, 'end' => 2014],
                'B8' => ['start' => 2014, 'end' => 'present'],
            ],
        ];

        return $mappings[$modelName] ?? [];
    }

    /**
     * Find which generation an engine belongs to
     */
    private function findGenerationForEngine(string $modelName, array $engine, array $generations): ?string
    {
        // Specific engine mappings based on production periods
        $engineMappings = [
            'Golf' => [
                '1.9 TDI' => ['IV', 'V'],
                '2.0 TDI' => ['V', 'VI', 'VII'],
                '1.4 TSI' => ['V', 'VI', 'VII', 'VIII'],
                '2.0 TSI' => ['V', 'VI', 'VII', 'VIII'],
                '1.6 TDI' => ['VI', 'VII'],
                '2.0 GTI' => ['I', 'II', 'V', 'VI'],
            ],
            'Corrado' => [
                '1.8' => ['G60'],
                '2.0' => ['VR6'],
                '2.8' => ['VR6'],
            ],
        ];

        $engineKey = $engine['displacement'] . ' ' . $engine['fuel_type'];

        if (isset($engineMappings[$modelName][$engineKey])) {
            return $engineMappings[$modelName][$engineKey][0];
        }

        return null;
    }

    /**
     * Add trim level to engine compatibility
     */
    private function addTrimEngineCompatibility(string $modelName, array $modelData): array
    {
        $modelData['trim_engine_compatibility'] = [];

        // Common trim to engine combinations
        $combinations = [
            'Golf' => [
                'GTI' => ['2.0 TSI', '2.0 TDI', '1.8 TSI'],
                'GTD' => ['2.0 TDI'],
                'GTE' => ['1.4 TSI Electric'],
                'R' => ['2.0 TSI'],
                'Trendline' => ['1.6 TDI', '1.6 MPI', '2.0 TDI'],
                'Comfortline' => ['1.6 TDI', '1.4 TSI', '2.0 TDI'],
                'Highline' => ['2.0 TDI', '2.0 TSI', '1.4 TSI'],
            ],
            'Polo' => [
                'GTI' => ['1.8 TSI', '2.0 TSI'],
                'GTD' => ['1.6 TDI', '2.0 TDI'],
                'Match' => ['1.2 TSI', '1.4 TDI', '1.6 TDI'],
                'Comfortline' => ['1.2 TSI', '1.4 TDI', '1.6 TDI'],
            ],
            'Corrado' => [
                'VR6' => ['2.8 VR6', '2.9 VR6'],
                'G60' => ['1.8 G60'],
            ],
        ];

        if (isset($combinations[$modelName])) {
            $modelData['trim_engine_compatibility'] = $combinations[$modelName];
        }

        return $modelData;
    }

    /**
     * Calculate production periods for engines
     */
    private function calculateProductionPeriods(string $modelName, array $modelData): array
    {
        $modelData['engine_production_periods'] = [];

        foreach ($modelData['engines'] as $engine) {
            $engineKey = $engine['displacement'] . ' ' . $engine['fuel_type'];

            // Common engine production periods
            $periods = [
                'Golf' => [
                    '1.9 TDI' => ['start' => 1997, 'end' => 2009],
                    '2.0 TDI' => ['start' => 2003, 'end' => 'present'],
                    '1.4 TSI' => ['start' => 2005, 'end' => 'present'],
                    '2.0 TSI' => ['start' => 2003, 'end' => 'present'],
                    '1.6 TDI' => ['start' => 2009, 'end' => 'present'],
                ],
                'Corrado' => [
                    '1.8 G60' => ['start' => 1989, 'end' => 1995],
                    '2.0 VR6' => ['start' => 1991, 'end' => 1995],
                    '2.9 VR6' => ['start' => 1992, 'end' => 1995],
                ],
            ];

            if (isset($periods[$modelName][$engineKey])) {
                $modelData['engine_production_periods'][$engineKey] = $periods[$modelName][$engineKey];
            }
        }

        return $modelData;
    }
}
