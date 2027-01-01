<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * Búsqueda de talleres por texto, servicio, marca, distancia y nota mínima.
 * La ubicación del visitante solo se usa aquí, durante la petición.
 */
class WorkshopSearch
{
    public const PER_PAGE = 20;

    public const PLACES_LIMIT = 500;

    public function __construct(private readonly array $criteria) {}

    public function workshops(): LengthAwarePaginator
    {
        $lat = $this->criteria['lat'];
        $lng = $this->criteria['lng'];
        $hasLocation = $lat !== null && $lng !== null;
        $needsDistances = $hasLocation && ($this->criteria['distance'] !== null || $this->sort() === 'distance');

        if ($needsDistances) {
            $items = $this->withRatings($this->filtered())
                ->get()
                ->map(fn (Workshop $workshop) => $this->withDistance($workshop, $lat, $lng))
                ->when($this->criteria['distance'] !== null, fn (Collection $items) => $items->filter(
                    fn (Workshop $workshop) => $workshop->distance_km !== null && $workshop->distance_km <= $this->criteria['distance'],
                ))
                ->sort(fn (Workshop $a, Workshop $b) => $this->compare($a, $b, $this->sort()))
                ->values();

            $page = Paginator::resolveCurrentPage();

            return (new LengthAwarePaginator(
                $items->forPage($page, self::PER_PAGE)->values(),
                $items->count(),
                self::PER_PAGE,
                $page,
                ['path' => Paginator::resolveCurrentPath(), 'query' => request()->query()],
            ))->through(fn (Workshop $workshop) => $this->present($workshop));
        }

        return $this->withRatings($this->filtered())
            ->orderByRaw('(SELECT AVG(rating) FROM workshop_reviews WHERE workshop_reviews.workshop_id = workshops.id AND hidden_at IS NULL) DESC NULLS LAST')
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Workshop $workshop) => $this->present($workshop));
    }

    /**
     * Puntos para el mapa, como mucho PLACES_LIMIT. Si hay más, se avisa con truncated.
     *
     * @return array{items: Collection, truncated: bool}
     */
    public function places(): array
    {
        $query = $this->filtered()
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->select(['id', 'name', 'city', 'lat', 'lng', 'source']);

        $lat = $this->criteria['lat'];
        $lng = $this->criteria['lng'];

        if ($lat === null || $lng === null) {
            $rows = $query->orderBy('name')->orderBy('id')->limit(self::PLACES_LIMIT + 1)->get();

            return [
                'items' => $rows->take(self::PLACES_LIMIT)
                    ->map(fn (Workshop $workshop) => $this->place($workshop))
                    ->values(),
                'truncated' => $rows->count() > self::PLACES_LIMIT,
            ];
        }

        $radius = $this->criteria['distance'];

        $matches = $query->get()
            ->map(fn (Workshop $workshop) => $this->withDistance($workshop, $lat, $lng))
            ->when($radius !== null, fn (Collection $workshops) => $workshops->filter(
                fn (Workshop $workshop) => $workshop->distance_km !== null && $workshop->distance_km <= $radius,
            ))
            ->sort(fn (Workshop $a, Workshop $b) => $this->comparePlaces($a, $b))
            ->values();

        return [
            'items' => $matches->take(self::PLACES_LIMIT)
                ->map(fn (Workshop $workshop) => $this->place($workshop))
                ->values(),
            'truncated' => $matches->count() > self::PLACES_LIMIT,
        ];
    }

    private function filtered(): Builder
    {
        $query = Workshop::query()->where('is_verified', true);

        if ($this->criteria['search'] !== null) {
            $like = SearchText::likePattern($this->criteria['search']);
            $query->where(fn (Builder $q) => $q
                ->whereRaw(SearchText::like('name'), [$like])
                ->orWhereRaw(SearchText::like('city'), [$like])
                ->orWhereRaw(SearchText::like('province'), [$like]));
        }

        if ($this->criteria['service'] !== null) {
            $this->whereListContains($query, 'services', $this->criteria['service']);
        }
        if ($this->criteria['brand'] !== null) {
            $this->whereListContains($query, 'brands', $this->criteria['brand']);
        }

        if ($this->criteria['min_rating'] !== null) {
            $query->whereIn('workshops.id', WorkshopReview::query()
                ->select('workshop_id')
                ->whereNull('hidden_at')
                ->groupBy('workshop_id')
                ->havingRaw('AVG(rating) >= CAST(? AS REAL)', [$this->criteria['min_rating']]));
        }

        $lat = $this->criteria['lat'];
        $lng = $this->criteria['lng'];
        if ($lat !== null && $lng !== null && $this->criteria['distance'] !== null) {
            $this->whereBoundingBox($query, $lat, $lng, $this->criteria['distance']);
        }

        return $query;
    }

    private function whereListContains(Builder $query, string $column, string $value): void
    {
        $needle = SearchText::normalize(trim($value));
        $driver = $query->getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            $query->whereRaw(
                "EXISTS (SELECT 1 FROM jsonb_array_elements_text(COALESCE(workshops.\"{$column}\"::jsonb, '[]'::jsonb)) AS item(value) WHERE ".SearchText::column('item.value').' = ?)',
                [$needle],
            );

            return;
        }

        if ($driver === 'sqlite') {
            $query->whereRaw(
                "EXISTS (SELECT 1 FROM json_each(COALESCE(workshops.\"{$column}\", '[]')) WHERE ".SearchText::column('json_each.value').' = ?)',
                [$needle],
            );

            return;
        }

        $query->whereRaw(SearchText::like("COALESCE(workshops.\"{$column}\", '[]')"), [SearchText::likePattern($value)]);
    }

    private function whereBoundingBox(Builder $query, float $lat, float $lng, float $radiusKm): void
    {
        $latDelta = $radiusKm / 111.0;
        $lngDelta = $radiusKm / (111.0 * max(cos(deg2rad($lat)), 0.01));

        $query->whereBetween('lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('lng', [$lng - $lngDelta, $lng + $lngDelta]);
    }

    private function withRatings(Builder $query): Builder
    {
        return $query
            ->withAvg('visibleReviews as reviews_avg_rating', 'rating')
            ->withCount('visibleReviews as reviews_count');
    }

    private function withDistance(Workshop $workshop, float $lat, float $lng): Workshop
    {
        $workshop->setAttribute('distance_km', $workshop->distanceFrom($lat, $lng));

        return $workshop;
    }

    private function sort(): string
    {
        $hasLocation = $this->criteria['lat'] !== null && $this->criteria['lng'] !== null;

        return $this->criteria['sort'] === 'distance' && $hasLocation ? 'distance' : 'rating';
    }

    private function compare(Workshop $a, Workshop $b, string $sort): int
    {
        if ($sort === 'distance') {
            $aDistance = $a->distance_km;
            $bDistance = $b->distance_km;
            if ($aDistance === null && $bDistance !== null) {
                return 1;
            }
            if ($aDistance !== null && $bDistance === null) {
                return -1;
            }
            if ($aDistance !== null && $bDistance !== null && $aDistance !== $bDistance) {
                return $aDistance <=> $bDistance;
            }
        }

        $aRating = $a->reviews_avg_rating;
        $bRating = $b->reviews_avg_rating;
        if ($aRating === null && $bRating !== null) {
            return 1;
        }
        if ($aRating !== null && $bRating === null) {
            return -1;
        }
        if ($aRating !== null && $bRating !== null && (float) $aRating !== (float) $bRating) {
            return (float) $bRating <=> (float) $aRating;
        }

        return strcasecmp($a->name, $b->name);
    }

    private function comparePlaces(Workshop $a, Workshop $b): int
    {
        $aDistance = $a->distance_km;
        $bDistance = $b->distance_km;
        if ($aDistance === null && $bDistance !== null) {
            return 1;
        }
        if ($aDistance !== null && $bDistance === null) {
            return -1;
        }
        if ($aDistance !== null && $bDistance !== null && $aDistance !== $bDistance) {
            return $aDistance <=> $bDistance;
        }

        return strcasecmp($a->name, $b->name) ?: $a->id <=> $b->id;
    }

    private function present(Workshop $workshop): array
    {
        $distance = $workshop->getAttribute('distance_km');
        if ($distance === null && $this->criteria['lat'] !== null && $this->criteria['lng'] !== null) {
            $distance = $workshop->distanceFrom((float) $this->criteria['lat'], (float) $this->criteria['lng']);
        }

        return [
            ...$workshop->only(['id', 'name', 'city', 'province']),
            'rating' => $workshop->reviews_avg_rating === null ? null : round((float) $workshop->reviews_avg_rating, 1),
            'reviews_count' => (int) ($workshop->reviews_count ?? 0),
            'distance_km' => $distance === null ? null : round((float) $distance, 1),
            'attribution' => $workshop->attribution(),
        ];
    }

    private function place(Workshop $workshop): array
    {
        return [
            ...$workshop->only(['id', 'name', 'city']),
            'lat' => (float) $workshop->lat,
            'lng' => (float) $workshop->lng,
            'attribution' => $workshop->attribution(),
        ];
    }
}
