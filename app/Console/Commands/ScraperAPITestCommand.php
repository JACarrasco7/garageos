<?php

namespace App\Console\Commands;

use App\Services\ScraperAPIService;
use Illuminate\Console\Command;

class ScraperAPITestCommand extends Command
{
    protected $signature = 'vehicles:test-scraperapi {url?}';
    protected $description = 'Test ScraperAPI integration for web scraping';

    private ScraperAPIService $scraperApi;

    public function __construct(ScraperAPIService $scraperApi)
    {
        parent::__construct();
        $this->scraperApi = $scraperApi;
    }

    public function handle(): int
    {
        $this->info('🧪 Testing ScraperAPI Integration...');

        if (!$this->scraperApi->isAvailable()) {
            $this->warn('⚠️  ScraperAPI not configured. Using fallback method.');
            $this->info('Set SCRAPERAPI_API_KEY in .env to use ScraperAPI.');
        } else {
            $this->info('✅ ScraperAPI configured!');
        }

        $testUrl = $this->argument('url') ?? 'https://en.wikipedia.org/wiki/Volkswagen_Golf';

        $this->newLine();
        $this->info("🔍 Scraping: {$testUrl}");

        try {
            $html = $this->scraperApi->scrape($testUrl);
            $this->info("✅ Success! Retrieved " . strlen($html) . " bytes");
            $this->info("📄 HTML preview: " . substr(strip_tags($html), 0, 200) . "...");

            $this->newLine();
            $this->info('💰 Account Info:');
            $accountInfo = $this->scraperApi->getAccountInfo();

            if ($accountInfo) {
                $this->table(
                    ['Credits Remaining', 'Request Cost', 'Total Requests'],
                    [
                        [$accountInfo['remaining_requests'] ?? 'N/A', $accountInfo['request_cost'] ?? 'N/A', $accountInfo['total_requests'] ?? 'N/A']
                    ]
                );
            } else {
                $this->line('Account info not available');
            }

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Error: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
