<?php

namespace App\Console\Commands;

use App\Modules\VehicleImport\Services\ScrapeCircuitBreaker;
use Illuminate\Console\Command;

class ScrapeResetCommand extends Command
{
    protected $signature = 'scrape:reset {domain?}';

    protected $description = 'Resetea el circuit breaker del scraper para un dominio (o todos)';

    public function handle(ScrapeCircuitBreaker $breaker): int
    {
        $domain = $this->argument('domain');

        if ($domain) {
            $breaker->reset($domain);
            $this->info("Circuit breaker reseteado para: {$domain}");
        } else {
            foreach (['m.mobile.de', 'www.mobile.de', 'suchen.mobile.de'] as $d) {
                $breaker->reset($d);
                $this->info("Reset: {$d}");
            }
        }

        return self::SUCCESS;
    }
}
