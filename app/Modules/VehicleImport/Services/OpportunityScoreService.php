<?php

namespace App\Modules\VehicleImport\Services;

class OpportunityScoreService
{
    public function score(array $calc, array $market): array
    {
        $totalLanded = (float) ($calc['summary']['total_landed'] ?? 0);
        $purchasePrice = (float) ($calc['summary']['purchase_price'] ?? 0);
        $marketAvg = $market['aggregated']['avg_price'] ?? null;
        $iedmtRate = (float) ($calc['iedmt']['rate_percent'] ?? 0);
        $transportMode = $calc['transport']['mode'] ?? 'truck';
        $transportKm = (int) ($calc['transport']['distance_km'] ?? 1500);

        if ($totalLanded <= 0 || ! $marketAvg) {
            return [
                'score' => null,
                'grade' => 'unknown',
                'breakdown' => ['reason' => 'Sin datos suficientes'],
                'recommendation' => 'Faltan datos del mercado español para evaluar la oportunidad.',
            ];
        }

        $score = 50;
        $breakdown = [];

        $diffPct = (($marketAvg - $totalLanded) / $marketAvg) * 100;

        if ($diffPct > 30) {
            $score += 25;
            $breakdown['savings'] = 'Ahorras '.round($diffPct, 1).'% vs mercado ES';
        } elseif ($diffPct > 15) {
            $score += 15;
            $breakdown['savings'] = 'Ahorras '.round($diffPct, 1).'% vs mercado ES';
        } elseif ($diffPct > 0) {
            $score += 5;
            $breakdown['savings'] = 'Ligero ahorro ('.round($diffPct, 1).'%)';
        } else {
            $score -= 15;
            $breakdown['savings'] = 'Sale '.abs(round($diffPct, 1)).'% más caro que en España';
        }

        if ($iedmtRate >= 14.75) {
            $score -= 12;
            $breakdown['co2_penalty'] = 'Banda CO2 máxima (14,75%)';
        } elseif ($iedmtRate >= 9.75) {
            $score -= 6;
            $breakdown['co2_penalty'] = 'Banda CO2 alta (9,75%)';
        } elseif ($iedmtRate <= 4.75) {
            $score += 5;
            $breakdown['co2_bonus'] = 'Banda CO2 baja (impuesto reducido)';
        }

        if ($transportMode === 'self' && $transportKm > 2000) {
            $score -= 8;
            $breakdown['transport_warning'] = 'Trayecto largo en modo autoconducción';
        } elseif ($transportMode === 'truck' && $transportKm < 800) {
            $score -= 3;
            $breakdown['transport_warning'] = 'Camión para distancia corta: considera autoconducción';
        }

        $taxBase = (float) ($calc['tax']['amount'] ?? 0);
        if ($taxBase > 0 && ($taxBase / $purchasePrice) > 0.10) {
            $score -= 5;
            $breakdown['tax_warning'] = 'ITP > 10% del valor del vehículo';
        }

        $homologation = (float) ($calc['homologation']['amount'] ?? 0);
        if ($homologation > 0) {
            $score -= 10;
            $breakdown['homologation_penalty'] = 'Necesita homologación individual (+€450, +21 días)';
        }

        $samples = (int) ($market['aggregated']['sample_size'] ?? 0);
        if ($samples >= 5) {
            $score += 3;
            $breakdown['data_quality'] = "Comparativa con {$samples} muestras reales";
        }

        $score = max(0, min(100, $score));

        $grade = match (true) {
            $score >= 80 => 'A',
            $score >= 65 => 'B',
            $score >= 50 => 'C',
            $score >= 35 => 'D',
            default => 'F',
        };

        $recommendation = match ($grade) {
            'A' => 'Excelente oportunidad. Ahorro significativo vs mercado español.',
            'B' => 'Buena oportunidad. Merece la pena importar.',
            'C' => 'Operación neutra. Depende de preferencias (color, equipamiento, urgencia).',
            'D' => 'Mala oportunidad. Mejor buscar otra unidad o comprar en España.',
            'F' => 'No compensa importar este vehículo. Descarta la operación.',
            default => 'Sin datos suficientes para una recomendación.',
        };

        return [
            'score' => $score,
            'grade' => $grade,
            'savings_pct_vs_market' => round($diffPct, 1),
            'breakdown' => $breakdown,
            'recommendation' => $recommendation,
        ];
    }
}
