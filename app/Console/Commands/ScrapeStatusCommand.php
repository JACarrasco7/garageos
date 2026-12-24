<?php

namespace App\Console\Commands;

use App\Modules\VehicleImport\Services\ScrapeCircuitBreaker;
use App\Modules\VehicleImport\Services\ScrapeGuard;
use Illuminate\Console\Command;

class ScrapeStatusCommand extends Command
{
    protected $signature = 'scrape:status {domain?}';

    protected $description = 'Muestra el estado del circuit breaker y rate limit';

    public function handle(ScrapeCircuitBreaker $breaker, ScrapeGuard $guard): int
    {
        $domain = $this->argument('domain') ?? 'm.mobile.de';
        $cb = $breaker->stats($domain);

        $this->info("=== Estado del scraper para: {$domain} ===");
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Estado', strtoupper($cb['state'])],
                ['Fallos consecutivos', $cb['failures']],
                ['Retry-after (s)', $cb['retry_after_seconds']],
                ['Cooldown activo', $guard->inCooldown($domain) ? 'SÍ' : 'NO'],
            ]
        );

        return self::SUCCESS;
    }
}
