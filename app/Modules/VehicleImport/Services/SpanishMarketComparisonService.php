<?php

namespace App\Modules\VehicleImport\Services;

use App\Modules\Listings\Models\Listing;

class SpanishMarketComparisonService
{
    public function compare(array $importData): array
    {
        $brand = $importData['brand'] ?? null;
        $model = $importData['model'] ?? null;
        $year = $importData['year'] ?? null;

        if (! $brand || ! $year) {
            return $this->noComparisonResult($importData);
        }

        $query = Listing::query()
            ->select('brand', 'model', 'year', 'price_eur', 'mileage_km', 'fuel_type', 'power_hp')
            ->where('brand', 'like', '%'.$brand.'%')
            ->whereBetween('year', [$year - 2, $year + 2]);

        if ($model) {
            $query->where('model', 'like', '%'.$model.'%');
        }

        $matches = $query->get();

        if ($matches->isEmpty()) {
            return $this->noComparisonResult($importData);
        }

        $avgPrice = $matches->avg('price_eur');
        $medianPrice = $this->median($matches->pluck('price_eur')->values()->all());

        $mostSimilar = $this->findMostSimilar($importData, $matches);

        $importPrice = (float) ($importData['purchase_price'] ?? 0);
        $fiscalValue = (float) ($importData['fiscal_value'] ?? $importPrice);
        $iedmt = (float) ($importData['iedmt_amount'] ?? 0);
        $tax = (float) ($importData['tax_amount'] ?? 0);
        $ivtm = (float) ($importData['ivtm_amount'] ?? 0);
        $homologation = (float) ($importData['homologation_amount'] ?? 0);
        $transport = (float) ($importData['transport_cost'] ?? 800);

        $totalImportCost = $importPrice + $iedmt + $tax + $ivtm + $homologation + $transport;

        return [
            'spain' => [
                'count' => $matches->count(),
                'avg_price' => (float) $avgPrice,
                'median_price' => (float) $medianPrice,
                'min_price' => (float) $matches->min('price_eur'),
                'max_price' => (float) $matches->max('price_eur'),
                'most_similar' => $mostSimilar,
            ],
            'germany_plus_taxes' => [
                'purchase_price' => $importPrice,
                'iedmt' => $iedmt,
                'tax' => $tax,
                'ivtm' => $ivtm,
                'homologation' => $homologation,
                'transport' => $transport,
                'total' => $totalImportCost,
            ],
            'comparison' => [
                'diff_vs_avg' => $totalImportCost - $avgPrice,
                'diff_vs_median' => $totalImportCost - $medianPrice,
                'savings_pct_vs_avg' => $avgPrice > 0 ? round((1 - $totalImportCost / $avgPrice) * 100, 1) : null,
                'savings_pct_vs_median' => $medianPrice > 0 ? round((1 - $totalImportCost / $medianPrice) * 100, 1) : null,
                'worth_it' => $totalImportCost < $medianPrice,
            ],
        ];
    }

    private function noComparisonResult(array $importData): array
    {
        $importPrice = (float) ($importData['purchase_price'] ?? 0);
        $iedmt = (float) ($importData['iedmt_amount'] ?? 0);
        $tax = (float) ($importData['tax_amount'] ?? 0);
        $ivtm = (float) ($importData['ivtm_amount'] ?? 0);
        $homologation = (float) ($importData['homologation_amount'] ?? 0);
        $transport = (float) ($importData['transport_cost'] ?? 800);

        return [
            'spain' => [
                'count' => 0,
                'avg_price' => null,
                'median_price' => null,
                'min_price' => null,
                'max_price' => null,
                'most_similar' => null,
            ],
            'germany_plus_taxes' => [
                'purchase_price' => $importPrice,
                'iedmt' => $iedmt,
                'tax' => $tax,
                'ivtm' => $ivtm,
                'homologation' => $homologation,
                'transport' => $transport,
                'total' => $importPrice + $iedmt + $tax + $ivtm + $homologation + $transport,
            ],
            'comparison' => [
                'diff_vs_avg' => null,
                'diff_vs_median' => null,
                'savings_pct_vs_avg' => null,
                'savings_pct_vs_median' => null,
                'worth_it' => null,
            ],
        ];
    }

    private function findMostSimilar(array $importData, $matches): ?array
    {
        $best = null;
        $bestScore = INF;

        foreach ($matches as $m) {
            $score = 0;

            if (isset($importData['mileage_km']) && $m->mileage_km) {
                $score += abs($importData['mileage_km'] - $m->mileage_km) / 1000;
            }

            if (isset($importData['power_kw']) && $m->power_hp) {
                $score += abs($importData['power_kw'] - $m->power_hp * 0.7355) / 10;
            }

            if (isset($importData['engine_cc']) && $m->engine_cc) {
                $score += abs($importData['engine_cc'] - $m->engine_cc) / 100;
            }

            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $m->toArray();
            }
        }

        return $best;
    }

    private function median(array $numbers): float
    {
        sort($numbers);
        $count = count($numbers);
        $middle = (int) floor($count / 2);

        if ($count % 2 === 0) {
            return ($numbers[$middle - 1] + $numbers[$middle]) / 2;
        }

        return $numbers[$middle];
    }
}
