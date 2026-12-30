<?php

namespace App\Modules\Vehicle\Support;

/**
 * Campos, rangos y nombres de la ficha técnica del coche (los del informe de la ITV).
 */
final class TechnicalSheet
{
    public const FIELDS = [
        'technical_variant',
        'engine_code',
        'engine_cc',
        'cylinders',
        'power_hp',
        'fiscal_power',
        'torque_nm',
        'transmission',
        'drive',
        'gears',
        'doors',
        'seats',
        'homologation_code',
        'kerb_weight',
        'gross_weight',
        'axle_weight_front',
        'axle_weight_rear',
        'trailer_weight_unbraked',
        'trailer_weight_braked',
        'length_mm',
        'width_mm',
        'height_mm',
        'wheelbase_mm',
        'front_track_mm',
        'rear_track_mm',
        'tire_size_standard',
        'tire_size_alternate',
    ];

    /** Campos que puede rellenar la consulta por matrícula. */
    public const LOOKUP_FIELDS = [
        'technical_variant',
        'engine_code',
        'cylinders',
        'fiscal_power',
        'kerb_weight',
        'gross_weight',
        'tire_size_standard',
        'doors',
        'seats',
    ];

    public const TRANSMISSIONS = ['manual', 'automatico', 'cvt'];

    public const DRIVES = ['fwd', 'rwd', '4wd', 'awd'];

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        $weight = ['nullable', 'integer', 'min:0', 'max:50000'];
        $measure = ['nullable', 'integer', 'min:0', 'max:10000'];

        return [
            'technical_variant' => ['nullable', 'string', 'max:100'],
            'engine_code' => ['nullable', 'string', 'max:30'],
            'engine_cc' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'cylinders' => ['nullable', 'integer', 'min:1', 'max:16'],
            'power_hp' => ['nullable', 'integer', 'min:0', 'max:3000'],
            'fiscal_power' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'torque_nm' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'transmission' => ['nullable', 'string', 'in:'.implode(',', self::TRANSMISSIONS)],
            'drive' => ['nullable', 'string', 'in:'.implode(',', self::DRIVES)],
            'gears' => ['nullable', 'integer', 'min:1', 'max:10'],
            'doors' => ['nullable', 'integer', 'min:1', 'max:6'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:100'],
            'homologation_code' => ['nullable', 'string', 'max:60'],
            'kerb_weight' => $weight,
            'gross_weight' => $weight,
            'axle_weight_front' => $weight,
            'axle_weight_rear' => $weight,
            'trailer_weight_unbraked' => $weight,
            'trailer_weight_braked' => $weight,
            'length_mm' => $measure,
            'width_mm' => $measure,
            'height_mm' => $measure,
            'wheelbase_mm' => $measure,
            'front_track_mm' => $measure,
            'rear_track_mm' => $measure,
            'tire_size_standard' => ['nullable', 'string', 'max:120'],
            'tire_size_alternate' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'technical_variant' => 'versión',
            'engine_code' => 'código de motor',
            'engine_cc' => 'cilindrada',
            'cylinders' => 'cilindros',
            'power_hp' => 'potencia',
            'fiscal_power' => 'potencia fiscal',
            'torque_nm' => 'par motor',
            'transmission' => 'cambio',
            'drive' => 'tracción',
            'gears' => 'número de marchas',
            'doors' => 'puertas',
            'seats' => 'plazas',
            'homologation_code' => 'contraseña de homologación',
            'kerb_weight' => 'tara',
            'gross_weight' => 'MMA',
            'axle_weight_front' => 'MMA del eje delantero',
            'axle_weight_rear' => 'MMA del eje trasero',
            'trailer_weight_unbraked' => 'remolque sin freno',
            'trailer_weight_braked' => 'remolque con freno',
            'length_mm' => 'largo',
            'width_mm' => 'ancho',
            'height_mm' => 'alto',
            'wheelbase_mm' => 'batalla',
            'front_track_mm' => 'vía delantera',
            'rear_track_mm' => 'vía trasera',
            'tire_size_standard' => 'neumáticos de serie',
            'tire_size_alternate' => 'neumáticos alternativos',
        ];
    }
}
