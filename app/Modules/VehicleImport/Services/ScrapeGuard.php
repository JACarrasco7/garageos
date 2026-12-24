<?php

namespace App\Modules\VehicleImport\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ScrapeGuard: rate limiter + jitter + generador de headers humanos
 * para hacer scraping menos detectable y menos agresivo.
 */
class ScrapeGuard
{
    public function __construct(
        private readonly int $perMinute,
        private readonly float $jitterMin,
        private readonly float $jitterMax,
        private readonly int $coolDownOnLimit,
        private readonly array $userAgents,
        private readonly array $acceptLanguages,
        private readonly array $referers,
    ) {}

    /**
     * Verifica rate limit. Devuelve true si puede proceder, false si debe esperar.
     */
    public function canRequest(string $domain): bool
    {
        $key = $this->rateLimitKey($domain);
        $count = (int) Cache::get($key, 0);

        return $count < $this->perMinute;
    }

    /**
     * Registra una request para el rate limiter (ventana de 60s).
     */
    public function recordRequest(string $domain): void
    {
        $key = $this->rateLimitKey($domain);
        $count = Cache::increment($key);
        if ($count === 1) {
            Cache::put($key, 1, 60);
        }
    }

    /**
     * Si el rate limit se activa, marca un cooldown más largo para el dominio.
     */
    public function triggerCooldown(string $domain): void
    {
        Cache::put($this->cooldownKey($domain), 1, $this->coolDownOnLimit);
        Log::warning('[ScrapeGuard] Cooldown triggered', [
            'domain' => $domain,
            'seconds' => $this->coolDownOnLimit,
        ]);
    }

    public function inCooldown(string $domain): bool
    {
        return Cache::has($this->cooldownKey($domain));
    }

    public function cooldownRemaining(string $domain): int
    {
        return Cache::get($this->cooldownKey($domain), 0) ? $this->coolDownOnLimit : 0;
    }

    /**
     * Espera jitter aleatorio (simula comportamiento humano).
     */
    public function waitJitter(): int
    {
        $seconds = mt_rand(
            (int) ($this->jitterMin * 100),
            (int) ($this->jitterMax * 100)
        ) / 100;
        $microseconds = (int) ($seconds * 1_000_000);

        if ($microseconds > 0) {
            usleep($microseconds);
        }

        return (int) $seconds;
    }

    /**
     * Genera headers HTTP realistas y variados por request.
     */
    public function humanHeaders(?string $referer = null): array
    {
        $ua = $this->userAgents[array_rand($this->userAgents)];
        $acceptLang = $this->acceptLanguages[array_rand($this->acceptLanguages)];

        $headers = [
            'User-Agent' => $ua,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => $acceptLang,
            'Accept-Encoding' => 'gzip, deflate, br',
            'Cache-Control' => 'no-cache',
            'Pragma' => 'no-cache',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'none',
            'Sec-Fetch-User' => '?1',
            'Upgrade-Insecure-Requests' => '1',
        ];

        if ($referer !== null) {
            $headers['Referer'] = $referer;
        } else {
            $headers['Referer'] = $this->referers[array_rand($this->referers)];
        }

        return $headers;
    }

    private function rateLimitKey(string $domain): string
    {
        return 'scrape:rl:'.md5($domain).':'.floor(time() / 60);
    }

    private function cooldownKey(string $domain): string
    {
        return 'scrape:cd:'.md5($domain);
    }
}
