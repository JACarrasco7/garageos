<?php

namespace App\Modules\Documents\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Contadores diarios por modelo y marcas de modelo caído en caché.
 */
class DocumentAiStats
{
    private const PREFIX = 'document-ai:';

    private const FAILED_TTL = 21_600;

    private const ROUTER_FAILED_TTL = 600;

    private const DAY_TTL = 86_400;

    private const ROUTER_MODEL = 'openrouter/free';

    public function modelKey(string $provider, string $model): string
    {
        return $provider.'|'.$model;
    }

    public function isModelFailed(string $provider, string $model): bool
    {
        return Cache::has($this->failedKey($provider, $model));
    }

    public function markModelFailed(string $provider, string $model): void
    {
        $ttl = ($provider === 'openrouter' && $model === self::ROUTER_MODEL)
            ? self::ROUTER_FAILED_TTL
            : self::FAILED_TTL;

        Cache::put($this->failedKey($provider, $model), true, $ttl);
    }

    public function recordUse(string $provider, string $model): void
    {
        $this->increment($this->statKey($provider, $model, 'usos'));
    }

    public function recordFailure(string $provider, string $model): void
    {
        $this->increment($this->statKey($provider, $model, 'fallos'));
    }

    /**
     * @return array<string, array{usos: int, fallos: int}>
     */
    public function today(): array
    {
        $prefix = self::PREFIX.'stats:'.now()->toDateString().':';
        $stats = [];

        $index = Cache::get($this->statsIndexKey(), []);
        $index = is_array($index) ? $index : [];

        foreach ($index as $entry) {
            if (! is_string($entry) || ! str_contains($entry, '|')) {
                continue;
            }

            [$provider, $model] = explode('|', $entry, 2);
            $stats[$entry] = [
                'provider' => $provider,
                'model' => $model,
                'usos' => (int) Cache::get($prefix.$entry.':usos', 0),
                'fallos' => (int) Cache::get($prefix.$entry.':fallos', 0),
            ];
        }

        return $stats;
    }

    public function deepseekUsesToday(): int
    {
        return (int) Cache::get(self::PREFIX.'deepseek-uses:'.now()->toDateString(), 0);
    }

    public function recordDeepseekUse(): int
    {
        $key = self::PREFIX.'deepseek-uses:'.now()->toDateString();
        Cache::add($key, 0, self::DAY_TTL);
        Cache::increment($key);

        return (int) Cache::get($key, 0);
    }

    private function increment(string $key): void
    {
        Cache::add($key, 0, self::DAY_TTL);
        Cache::increment($key);
    }

    private function failedKey(string $provider, string $model): string
    {
        return self::PREFIX.'failed:'.$this->modelKey($provider, $model);
    }

    private function statKey(string $provider, string $model, string $metric): string
    {
        $entry = $this->modelKey($provider, $model);
        $indexKey = $this->statsIndexKey();
        $index = Cache::get($indexKey, []);

        if (! is_array($index)) {
            $index = [];
        }

        if (! in_array($entry, $index, true)) {
            $index[] = $entry;
            Cache::put($indexKey, $index, self::DAY_TTL);
        }

        return self::PREFIX.'stats:'.now()->toDateString().':'.$entry.':'.$metric;
    }

    private function statsIndexKey(): string
    {
        return self::PREFIX.'stats-index:'.now()->toDateString();
    }
}
