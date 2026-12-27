<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Support\Collection;

/**
 * Búsqueda corta de talleres publicados para elegir taller en el formulario de mantenimiento.
 */
class WorkshopPicker
{
    public const LIMIT = 20;

    public function search(?string $term): Collection
    {
        $needle = mb_strtolower(trim((string) $term));

        if ($needle === '') {
            return collect();
        }

        $like = '%'.$needle.'%';

        return Workshop::where('is_verified', true)
            ->where(fn ($query) => $query
                ->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(city) LIKE ?', [$like])
                ->orWhereRaw('LOWER(province) LIKE ?', [$like]))
            ->orderByRaw('CASE WHEN LOWER(name) LIKE ? OR LOWER(city) LIKE ? THEN 0 ELSE 1 END', [$like, $like])
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'city', 'province'])
            ->map(fn (Workshop $workshop) => [
                'id' => $workshop->id,
                'name' => $workshop->name,
                'city' => $workshop->city,
                'province' => $workshop->province,
            ]);
    }
}
