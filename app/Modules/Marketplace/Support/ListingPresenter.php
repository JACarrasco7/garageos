<?php

namespace App\Modules\Marketplace\Support;

use App\Modules\Marketplace\Models\MarketplaceListing;

/**
 * Lo único de un anuncio que puede ver otro usuario: nada de correo, matrícula, bastidor ni precio de compra.
 */
class ListingPresenter
{
    public static function card(MarketplaceListing $listing): array
    {
        $vehicle = $listing->vehicle;

        return [
            ...$listing->only(['id', 'title', 'price', 'is_negotiable', 'location_city', 'location_region', 'status']),
            'expired' => $listing->expires_at?->isPast() ?? false,
            'photo' => $vehicle?->photos->firstWhere('category', '!=', 'documento')?->thumbnail_url,
            'year' => $vehicle?->year,
            'current_km' => $vehicle?->current_km,
            'fuel_type' => $vehicle?->fuel_type?->value,
            'has_history' => (bool) $vehicle?->share_history,
        ];
    }
}
