<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Servicios y marcas de los talleres publicados para los filtros del directorio.
 * Se calculan una vez y se guardan en caché hasta que cambia algún taller.
 */
class WorkshopFilterOptions
{
    private const CACHE_KEY = 'workshops:filter-options';

    private const CACHE_SECONDS = 600;

    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => self::build());
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private static function build(): array
    {
        $rows = Workshop::where('is_verified', true)->get(['services', 'brands']);

        return [
            'services' => self::distinct($rows->flatMap(fn (Workshop $workshop) => $workshop->services ?? [])),
            'brands' => self::distinct($rows->flatMap(fn (Workshop $workshop) => $workshop->brands ?? [])),
        ];
    }

    private static function distinct(Collection $values): array
    {
        return $values
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn (string $value) => trim($value))
            ->unique(fn (string $value) => mb_strtolower($value))
            ->sortBy(fn (string $value) => mb_strtolower($value))
            ->values()
            ->all();
    }
}
