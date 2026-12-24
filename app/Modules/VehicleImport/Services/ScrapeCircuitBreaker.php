<?php

namespace App\Modules\VehicleImport\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Circuit breaker para evitar baneos por scraping agresivo.
 *
 * Estado por dominio:
 *  - 'closed':    funciona normal
 *  - 'open':      bloqueado por cooldown (rechaza requests)
 *  - 'half_open': permite un request de prueba
 *
 * Persistencia: en cache (Laravel Cache) con TTL = cooldown_seconds.
 */
class ScrapeCircuitBreaker
{
    private const STATE_CLOSED = 'closed';

    private const STATE_OPEN = 'open';

    private const STATE_HALF_OPEN = 'half_open';

    public function __construct(
        private readonly int $failureThreshold,
        private readonly int $cooldownSeconds,
        private readonly int $maxBackoffSeconds,
    ) {}

    /**
     * Permite ejecutar una request si el circuito no está abierto.
     */
    public function allow(string $domain): bool
    {
        $state = $this->getState($domain);

        if ($state === self::STATE_CLOSED) {
            return true;
        }

        if ($state === self::STATE_OPEN) {
            return false;
        }

        // half_open: dejamos pasar una request de prueba
        return true;
    }

    /**
     * Registra un éxito y resetea el circuito.
     */
    public function recordSuccess(string $domain): void
    {
        Cache::forget($this->failuresKey($domain));
        Cache::forget($this->blockedUntilKey($domain));
        Cache::forget($this->stateKey($domain));
    }

    /**
     * Registra un fallo. Si alcanza el umbral, abre el circuito.
     */
    public function recordFailure(string $domain): void
    {
        // Cache::increment devuelve false si la key no existe (depende del driver)
        $current = (int) Cache::get($this->failuresKey($domain), 0);
        $new = $current + 1;
        // Guardar por 24h (más que el cooldown máximo)
        Cache::put($this->failuresKey($domain), $new, max(86400, $this->maxBackoffSeconds));

        if ($new >= $this->failureThreshold) {
            $this->open($domain);
        }
    }

    /**
     * Abre el circuito (bloquea el dominio durante cooldown + backoff progresivo).
     */
    public function open(string $domain, ?int $duration = null): void
    {
        $currentFailures = (int) Cache::get($this->failuresKey($domain), 0);
        $exceeded = max(0, $currentFailures - $this->failureThreshold);

        // Backoff exponencial: cada fallo extra duplica el cooldown
        $multiplier = min(8, 1 + $exceeded);
        $cooldown = $duration ?? min(
            $this->maxBackoffSeconds,
            $this->cooldownSeconds * $multiplier
        );

        Cache::put($this->blockedUntilKey($domain), now()->timestamp + $cooldown, $cooldown + 60);
        Cache::put($this->stateKey($domain), self::STATE_OPEN, $cooldown + 60);

        Log::warning('[ScrapeCircuitBreaker] Domain blocked', [
            'domain' => $domain,
            'failures' => $currentFailures,
            'cooldown_seconds' => $cooldown,
            'until' => now()->timestamp + $cooldown,
        ]);
    }

    /**
     * Cierra manualmente el circuito (admin/debug).
     */
    public function reset(string $domain): void
    {
        $this->recordSuccess($domain);
    }

    /**
     * Estado actual del circuito para un dominio.
     */
    public function getState(string $domain): string
    {
        $until = Cache::get($this->blockedUntilKey($domain));
        if ($until !== null && now()->timestamp < (int) $until) {
            return self::STATE_OPEN;
        }

        if ($until !== null) {
            // Cooldown expiró: pasamos a half_open para probar
            Cache::put($this->stateKey($domain), self::STATE_HALF_OPEN, 300);

            return self::STATE_HALF_OPEN;
        }

        return self::STATE_CLOSED;
    }

    /**
     * Segundos restantes hasta que el dominio vuelva a estar disponible.
     */
    public function retryAfter(string $domain): int
    {
        $until = Cache::get($this->blockedUntilKey($domain), 0);
        $diff = (int) $until - now()->timestamp;

        return max(0, $diff);
    }

    public function stats(string $domain): array
    {
        return [
            'domain' => $domain,
            'state' => $this->getState($domain),
            'failures' => (int) Cache::get($this->failuresKey($domain), 0),
            'retry_after_seconds' => $this->retryAfter($domain),
        ];
    }

    private function failuresKey(string $domain): string
    {
        return 'scrape:cb:failures:'.md5($domain);
    }

    private function blockedUntilKey(string $domain): string
    {
        return 'scrape:cb:blocked:'.md5($domain);
    }

    private function stateKey(string $domain): string
    {
        return 'scrape:cb:state:'.md5($domain);
    }
}
