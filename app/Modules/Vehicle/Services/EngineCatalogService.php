<?php

namespace App\Modules\Vehicle\Services;

use App\Modules\Vehicle\Models\EngineVariant;
use App\Modules\Vehicle\Support\VehicleNameKey;

class EngineCatalogService
{
    private const CV_PER_KW = 1.35962;

    private const MAX_RESULTS = 30;

    private const MIN_REGISTRATIONS = 3;

    private const YEAR_WINDOW = 1;

    public function __construct(private CarDataService $carData) {}

    /**
     * Lista corta de motores para un coche, sin repetidos y de más a menos matriculaciones.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $brand, string $model, ?int $year = null, ?string $fuel = null): array
    {
        $brandName = $this->carData->normalizeBrandName($brand);
        $modelKey = VehicleNameKey::of($model);

        $groups = $this->grouped($brandName, $year, $fuel, $modelKey)[$modelKey] ?? [];

        uasort($groups, fn (array $a, array $b) => $b['registrations'] <=> $a['registrations']);

        return array_values(array_map(
            fn (array $group) => [
                'fuel_type' => $group['fuel_type'],
                'engine_cc' => $group['engine_cc'],
                'power_kw' => round($group['power_kw'], 2),
                'power_cv' => (int) round($group['power_kw'] * self::CV_PER_KW),
                'co2' => $group['co2'],
                'year_from' => $group['year_from'],
                'year_to' => $group['year_to'],
                'commercial_name' => $group['commercial_name'],
                'sources' => array_values(array_filter(
                    EngineVariant::SOURCES,
                    fn (string $source) => isset($group['sources'][$source]),
                )),
            ],
            array_slice($groups, 0, self::MAX_RESULTS),
        ));
    }

    /**
     * Sugerencias de modelo: con año solo quedan los que tienen algún motor que cumple,
     * salvo los modelos sin ningún dato en engine_variants, que se siguen sugiriendo.
     *
     * @param  list<string>  $catalogModels
     * @return list<string>
     */
    public function filterModelsForYear(string $brand, int $year, array $catalogModels): array
    {
        $brandName = $this->carData->normalizeBrandName($brand);
        $groups = $this->grouped($brandName, $year, null, null);

        $withData = EngineVariant::query()
            ->where('brand', $brandName)
            ->pluck('model')
            ->map(fn (string $model) => VehicleNameKey::of($model))
            ->unique();

        return array_values(array_filter(
            $catalogModels,
            function (string $model) use ($withData, $groups): bool {
                $key = VehicleNameKey::of($model);

                return ! $withData->contains($key) || isset($groups[$key]);
            },
        ));
    }

    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function grouped(string $brandName, ?int $year, ?string $fuel, ?string $modelKey): array
    {
        $variants = EngineVariant::query()
            ->where('brand', $brandName)
            ->when($fuel !== null, fn ($query) => $query->where('fuel_type', $fuel))
            ->when($year !== null, fn ($query) => $query->where(fn ($query) => $query
                ->whereNotNull('year_counts')
                ->orWhere(fn ($query) => $query
                    ->where('year_from', '<=', $year)
                    ->where(fn ($query) => $query->whereNull('year_to')->orWhere('year_to', '>=', $year)))))
            ->orderBy('id')
            ->cursor();

        $groups = [];

        foreach ($variants as $variant) {
            $variantModelKey = VehicleNameKey::of($variant->model);

            if ($modelKey !== null && $variantModelKey !== $modelKey) {
                continue;
            }

            $groupKey = $this->groupKey($variant);

            $groups[$variantModelKey][$groupKey] ??= [
                'registrations' => 0,
                'fuel_type' => $variant->fuel_type->value,
                'engine_cc' => $variant->engine_cc,
                'power_kw' => $variant->power_kw,
                'co2' => $variant->co2,
                'year_from' => $variant->year_from,
                'year_to' => $variant->year_to,
                'commercial_name' => $variant->commercial_name,
                'sources' => [],
            ];

            $group = &$groups[$variantModelKey][$groupKey];
            $group['registrations'] += $this->registrationCount($variant, $year);
            $group['co2'] ??= $variant->co2;
            $group['commercial_name'] ??= $variant->commercial_name;
            $group['year_from'] = min($group['year_from'], $variant->year_from);
            $group['year_to'] = $group['year_to'] === null || $variant->year_to === null
                ? null
                : max($group['year_to'], $variant->year_to);
            $group['sources'][$variant->source] = true;
            unset($group);
        }

        foreach ($groups as $variantModelKey => $modelGroups) {
            $groups[$variantModelKey] = array_filter(
                $modelGroups,
                fn (array $group) => $group['registrations'] >= self::MIN_REGISTRATIONS,
            );

            if ($groups[$variantModelKey] === []) {
                unset($groups[$variantModelKey]);
            }
        }

        return $groups;
    }

    private function registrationCount(EngineVariant $variant, ?int $year): int
    {
        if ($year === null || $variant->year_counts === null) {
            return $variant->registrations;
        }

        $total = 0;

        foreach ($variant->year_counts as $variantYear => $count) {
            $variantYear = (int) $variantYear;

            if ($variantYear >= $year - self::YEAR_WINDOW && $variantYear <= $year + self::YEAR_WINDOW) {
                $total += (int) $count;
            }
        }

        return $total;
    }

    private function groupKey(EngineVariant $variant): string
    {
        return implode('|', [
            $variant->fuel_type->value,
            $variant->engine_cc ?? 'null',
            number_format($variant->power_kw, 2, '.', ''),
        ]);
    }
}
