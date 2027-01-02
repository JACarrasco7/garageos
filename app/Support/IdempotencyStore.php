<?php

namespace App\Support;

use App\Models\IdempotencyRecord;
use Illuminate\Support\Facades\Cache;

/**
 * Recuerda los envíos ya guardados por usuario y clave. La caché acelera el reintento inmediato;
 * la base de datos lo recuerda mucho más tiempo (por ejemplo, si se cortó la respuesta).
 */
class IdempotencyStore
{
    private const CACHE_TTL_SECONDS = 3600;

    public function remembered(int $userId, string $key): ?string
    {
        $cached = Cache::get(self::cacheKey($userId, $key));

        if (is_string($cached)) {
            return $cached;
        }

        $location = IdempotencyRecord::query()
            ->where('user_id', $userId)
            ->where('key_hash', self::hash($key))
            ->value('location');

        if (! is_string($location)) {
            return null;
        }

        Cache::put(self::cacheKey($userId, $key), $location, self::CACHE_TTL_SECONDS);

        return $location;
    }

    public function remember(int $userId, string $key, string $location): void
    {
        Cache::put(self::cacheKey($userId, $key), $location, self::CACHE_TTL_SECONDS);

        IdempotencyRecord::query()->updateOrCreate(
            ['user_id' => $userId, 'key_hash' => self::hash($key)],
            ['location' => $location],
        );
    }

    public static function lockKey(int $userId, string $key): string
    {
        return "idempotency:{$userId}:".self::hash($key).':lock';
    }

    private static function cacheKey(int $userId, string $key): string
    {
        return "idempotency:{$userId}:".self::hash($key);
    }

    private static function hash(string $key): string
    {
        return hash('sha256', $key);
    }
}
