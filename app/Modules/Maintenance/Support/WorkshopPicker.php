<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Maintenance\Models\Workshop;
use App\Support\SearchText;
use Illuminate\Support\Collection;

/**
 * Búsqueda corta de talleres publicados para elegir taller en el formulario de mantenimiento.
 */
class WorkshopPicker
{
    public const LIMIT = 20;

    public function search(?string $term): Collection
    {
        $needle = SearchText::normalize(trim((string) $term));

        if ($needle === '') {
            return collect();
        }

        $like = SearchText::likePattern($needle);

        return Workshop::where('is_verified', true)
            ->where(fn ($query) => $query
                ->whereRaw(SearchText::like('name'), [$like])
                ->orWhereRaw(SearchText::like('city'), [$like])
                ->orWhereRaw(SearchText::like('province'), [$like]))
            ->orderByRaw('CASE WHEN '.SearchText::like('name').' OR '.SearchText::like('city').' THEN 0 ELSE 1 END', [$like, $like])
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
