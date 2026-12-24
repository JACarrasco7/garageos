<?php

namespace App\Modules\VehicleImport\Services;

use App\Modules\Listings\Models\Listing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MarketAggregatorService
{
    private const CACHE_TTL = 43200; // 12h

    public function __construct(
        private readonly ParecdiasScraperService $parecdias,
        private readonly Km77ScraperService $km77,
    ) {}

    public function compare(array $data): array
    {
        $brand = $data['brand'] ?? null;
        $model = $data['model'] ?? null;
        $year = $data['year'] ?? null;
        $mileage = $data['mileage_km'] ?? null;

        if (! $brand || ! $year) {
            return $this->empty();
        }

        $cacheKey = 'market_agg_'.md5(strtolower("$brand|$model|$year|$mileage"));

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($brand, $model, $year, $mileage) {
            $sources = [
                'internal' => $this->fromInternal($brand, $model, $year, $mileage),
                'parecdias' => $this->fromParecdias($brand, $model, $year, $mileage),
            ];

            $prices = array_filter(array_map(fn ($s) => $s['avg_price'] ?? null, $sources));
            $samples = array_sum(array_map(fn ($s) => $s['sample_size'] ?? 0, $sources));

            if (empty($prices)) {
                return $this->empty();
            }

            $minPrice = min($prices);
            $maxPrice = max($prices);
            $avgPrice = array_sum($prices) / count($prices);

            return [
                'sources' => $sources,
                'aggregated' => [
                    'min_price' => (float) $minPrice,
                    'max_price' => (float) $maxPrice,
                    'avg_price' => round($avgPrice, 2),
                    'sample_size' => $samples,
                    'sources_count' => count($sources),
                ],
            ];
        });
    }

    private function empty(): array
    {
        return [
            'sources' => [
                'internal' => ['available' => false, 'avg_price' => null],
                'parecdias' => ['available' => false, 'avg_price' => null],
            ],
            'aggregated' => [
                'min_price' => null,
                'max_price' => null,
                'avg_price' => null,
                'sample_size' => 0,
                'sources_count' => 0,
            ],
        ];
    }

    private function fromInternal(string $brand, ?string $model, int $year, ?int $mileage): array
    {
        try {
            $query = Listing::query()
                ->select('price_eur', 'mileage_km', 'year', 'power_hp', 'model')
                ->where('brand', 'like', '%'.$brand.'%')
                ->whereBetween('year', [$year - 2, $year + 2]);

            if ($model) {
                $query->where('model', 'like', '%'.$model.'%');
            }

            $listings = $query->get();

            if ($listings->isEmpty()) {
                return ['available' => false, 'avg_price' => null];
            }

            $avg = (float) $listings->avg('price_eur');
            $similar = $this->findSimilar($listings, $mileage);

            return [
                'available' => true,
                'source' => 'GarageOS Listings',
                'sample_size' => $listings->count(),
                'avg_price' => round($avg, 2),
                'min_price' => (float) $listings->min('price_eur'),
                'max_price' => (float) $listings->max('price_eur'),
                'most_similar' => $similar,
            ];
        } catch (\Exception $e) {
            Log::warning('[MarketAggregator] internal listings failed', ['error' => $e->getMessage()]);

            return ['available' => false, 'avg_price' => null];
        }
    }

    private function fromParecdias(string $brand, ?string $model, int $year, ?int $mileage): array
    {
        try {
            if (! $model) {
                return ['available' => false, 'avg_price' => null];
            }
            $data = $this->parecdias->getMarketPrice($brand, $model, $year, $mileage ?? 100000);
            if (empty($data['avg_price'])) {
                return ['available' => false, 'avg_price' => null];
            }

            return [
                'available' => true,
                'source' => 'Parecdias.com',
                'sample_size' => 0,
                'avg_price' => (float) $data['avg_price'],
                'min_price' => isset($data['min_price']) ? (float) $data['min_price'] : null,
                'max_price' => isset($data['max_price']) ? (float) $data['max_price'] : null,
            ];
        } catch (\Exception $e) {
            Log::warning('[MarketAggregator] parecdias failed', ['error' => $e->getMessage()]);

            return ['available' => false, 'avg_price' => null];
        }
    }

    private function findSimilar($listings, ?int $targetMileage): ?array
    {
        if (! $targetMileage) {
            return $listings->sortBy('price_eur')->first()?->toArray();
        }

        $best = null;
        $bestDiff = PHP_INT_MAX;
        foreach ($listings as $l) {
            if (! $l->mileage_km) {
                continue;
            }
            $diff = abs($l->mileage_km - $targetMileage);
            if ($diff < $bestDiff) {
                $bestDiff = $diff;
                $best = $l;
            }
        }

        return $best?->toArray();
    }
}
