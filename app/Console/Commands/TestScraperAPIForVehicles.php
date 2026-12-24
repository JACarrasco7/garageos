<?php

namespace App\Console\Commands;

use App\Services\ScraperAPIService;
use App\Services\WikipediaVehicleScraper;
use Illuminate\Console\Command;

class TestScraperAPIForVehicles extends Command
{
    protected $signature = 'vehicles:test-scraper-dataset {brand? : Brand to test (default: Volkswagen)} {--model= : Specific model to test}';
    protected $description = 'Test ScraperAPI integration for vehicle dataset scraping';

    private ScraperAPIService $scraperApi;
    private WikipediaVehicleScraper $scraper;

    public function __construct(ScraperAPIService $scraperApi, WikipediaVehicleScraper $scraper)
    {
        parent::__construct();
        $this->scraperApi = $scraperApi;
        $this->scraper = $scraper;
    }

    public function handle(): int
    {
        $this->info('🧪 Testing ScraperAPI for Vehicle Dataset...');

        // Check ScraperAPI availability
        $this->checkScraperAPIAvailability();

        $brand = $this->argument('brand') ?? 'Volkswagen';
        $model = $this->option('model');

        $this->newLine();
        $this->info("🔍 Testing Brand: {$brand}");

        if ($model) {
            return $this->testSpecificModel($brand, $model);
        } else {
            return $this->testBrandModels($brand);
        }
    }

    private function checkScraperAPIAvailability(): void
    {
        $this->newLine();

        if ($this->scraperApi->isAvailable()) {
            $this->info('✅ ScraperAPI configured!');

            $accountInfo = $this->scraperApi->getAccountInfo();
            if ($accountInfo) {
                $this->table(
                    ['Credits Remaining', 'Request Cost', 'Total Requests'],
                    [
                        [$accountInfo['remaining_requests'] ?? 'N/A', $accountInfo['request_cost'] ?? 'N/A', $accountInfo['total_requests'] ?? 'N/A']
                    ]
                );
            }
        } else {
            $this->warn('⚠️  ScraperAPI not configured');
            $this->line('   Set SCRAPERAPI_API_KEY in .env to use ScraperAPI.');
            $this->line('   Using fallback method instead.');
        }
    }

    private function testSpecificModel(string $brand, string $model): int
    {
        $this->newLine();
        $this->info("📋 Testing Model: {$model}");

        $wikiUrl = $this->buildWikipediaUrl($model);
        $this->info("🔗 URL: {$wikiUrl}");

        try {
            $startTime = microtime(true);

            // Test basic scrape
            $this->line('⏳ Testing basic scrape...');
            $html = $this->scraperApi->scrape($wikiUrl);

            $endTime = microtime(true);
            $timeElapsed = round(($endTime - $startTime) * 1000, 2);

            $this->info("✅ Basic scrape completed in {$timeElapsed}ms");
            $this->info("📄 HTML size: " . number_format(strlen($html)) . " bytes");
            $this->info("📝 HTML preview: " . substr(strip_tags($html), 0, 300) . "...");

            // Test with JavaScript
            $this->newLine();
            $this->line('⏳ Testing scrape with JavaScript rendering...');
            $htmlWithJS = $this->scraperApi->scrapeWithJS($wikiUrl);
            $this->info("✅ JS scrape completed. Size: " . number_format(strlen($htmlWithJS)) . " bytes");

            // Test from Spain
            $this->newLine();
            $this->line('⏳ Testing scrape from Spain...');
            $htmlFromSpain = $this->scraperApi->scrapeFromCountry($wikiUrl, 'es');
            $this->info("✅ Spanish scrape completed. Size: " . number_format(strlen($htmlFromSpain)) . " bytes");

            $this->newLine();
            $this->info('🎉 All tests passed successfully!');
            $this->info('💡 Ready to scrape full vehicle dataset');

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Error: {$e->getMessage()}");
            return self::FAILURE;
        }
    }

    private function testBrandModels(string $brand): int
    {
        $this->newLine();
        $this->info('🚗 Testing multiple models...');

        $models = $this->getModelsForBrand($brand);
        $results = [];

        foreach (array_slice($models, 0, 3) as $model) {
            $this->line("⏳ Testing {$model}...");

            $wikiUrl = $this->buildWikipediaUrl($model);

            try {
                $startTime = microtime(true);
                $html = $this->scraperApi->scrape($wikiUrl);
                $endTime = microtime(true);
                $timeElapsed = round(($endTime - $startTime) * 1000, 2);

                $results[] = [
                    'model' => $model,
                    'status' => '✅',
                    'time_ms' => $timeElapsed,
                    'size_kb' => round(strlen($html) / 1024, 2),
                    'error' => null,
                ];

            } catch (\Exception $e) {
                $results[] = [
                    'model' => $model,
                    'status' => '❌',
                    'time_ms' => 'N/A',
                    'size_kb' => 'N/A',
                    'error' => $e->getMessage(),
                ];
            }
        }

        $this->newLine();
        $this->table(
            ['Model', 'Status', 'Time (ms)', 'Size (KB)', 'Error'],
            $results
        );

        $successful = count(array_filter($results, fn($r) => $r['status'] === '✅'));
        $this->newLine();
        $this->info("📊 Results: {$successful}/" . count($results) . " models scraped successfully");

        if ($successful === count($results)) {
            return self::SUCCESS;
        } else {
            return self::FAILURE;
        }
    }

    private function buildWikipediaUrl(string $model): string
    {
        $formattedModel = str_replace(' ', '_', $model);
        return "https://en.wikipedia.org/wiki/Volkswagen_{$formattedModel}";
    }

    private function getModelsForBrand(string $brand): array
    {
        if ($brand === 'Volkswagen') {
            return [
                'Golf',
                'Polo',
                'Passat',
                'Tiguan',
                'Touareg',
                'Touran',
                'Sharan',
                'Scirocco',
                'Corrado',
                'Jetta',
            ];
        }

        return [];
    }
}
