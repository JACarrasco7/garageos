<?php

namespace App\Modules\Documents\Support;

use App\Modules\Vehicle\Models\Vehicle;

class FichaSpecMapper
{
    private const MAP = [
        'version' => 'technical_variant',
        'codigo_motor' => 'engine_code',
        'cilindrada_cc' => 'engine_cc',
        'cilindros' => 'cylinders',
        'potencia_cv' => 'power_hp',
        'potencia_fiscal' => 'fiscal_power',
        'par_nm' => 'torque_nm',
        'cambio' => 'transmission',
        'traccion' => 'drive',
        'marchas' => 'gears',
        'puertas' => 'doors',
        'plazas' => 'seats',
        'homologacion' => 'homologation_code',
        'tara_kg' => 'kerb_weight',
        'mma_kg' => 'gross_weight',
        'mma_eje_delantero_kg' => 'axle_weight_front',
        'mma_eje_trasero_kg' => 'axle_weight_rear',
        'remolque_sin_freno_kg' => 'trailer_weight_unbraked',
        'remolque_con_freno_kg' => 'trailer_weight_braked',
        'largo_mm' => 'length_mm',
        'ancho_mm' => 'width_mm',
        'alto_mm' => 'height_mm',
        'batalla_mm' => 'wheelbase_mm',
        'via_delantera_mm' => 'front_track_mm',
        'via_trasera_mm' => 'rear_track_mm',
        'neumaticos_serie' => 'tire_size_standard',
        'neumaticos_alternativos' => 'tire_size_alternate',
    ];

    /**
     * @param  array<string, mixed>  $ficha
     * @return array<string, mixed>
     */
    public function specs(array $ficha): array
    {
        $specs = [];

        foreach (self::MAP as $from => $to) {
            $value = $ficha[$from] ?? null;

            if ($value !== null && $value !== '') {
                $specs[$to] = $value;
            }
        }

        if (! isset($specs['power_hp']) && isset($ficha['potencia_kw']) && is_numeric($ficha['potencia_kw'])) {
            $specs['power_hp'] = (int) round((float) $ficha['potencia_kw'] * 1.35962);
        }

        return $specs;
    }

    /**
     * @param  array<string, mixed>  $ficha
     * @return array<int, string>
     */
    public function identityWarnings(array $ficha, Vehicle $vehicle): array
    {
        $warnings = [];
        $vin = $ficha['bastidor'] ?? null;
        $plate = $ficha['matricula'] ?? null;

        if (is_string($vin) && $vin !== '' && filled($vehicle->vin) && strtoupper($vin) !== strtoupper(trim($vehicle->vin))) {
            $warnings[] = "El bastidor de la ficha ({$vin}) no es el de este coche ({$vehicle->vin}). No se mezclarán los datos.";
        }

        if (is_string($plate) && $plate !== '' && filled($vehicle->plate) && Vehicle::normalizePlate($plate) !== Vehicle::normalizePlate($vehicle->plate)) {
            $warnings[] = "La matrícula de la ficha ({$plate}) no es la de este coche ({$vehicle->plate}). No se mezclarán los datos.";
        }

        return $warnings;
    }
}
