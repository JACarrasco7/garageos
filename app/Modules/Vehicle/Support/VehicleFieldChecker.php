<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Vehicle\Models\Vehicle;
use DateTimeImmutable;

/**
 * Comprobación única de los campos del coche (foto, consulta por matrícula y alta a mano).
 * Cada campo devuelve ok, dudoso o no_valido con el motivo en español.
 */
final class VehicleFieldChecker
{
    public const OK = 'ok';

    public const DUDOSO = 'dudoso';

    public const NO_VALIDO = 'no_valido';

    /** Campo canónico (ficha) => campo del formulario del coche. */
    private const VEHICLE_FIELDS = [
        'bastidor' => 'vin',
        'matricula' => 'plate',
        'homologacion' => 'specs.homologation_code',
        'tara_kg' => 'specs.kerb_weight',
        'mma_kg' => 'specs.gross_weight',
        'potencia_cv' => 'specs.power_hp',
        'cilindrada_cc' => 'specs.engine_cc',
        'plazas' => 'specs.seats',
        'largo_mm' => 'specs.length_mm',
        'ancho_mm' => 'specs.width_mm',
        'alto_mm' => 'specs.height_mm',
        'batalla_mm' => 'specs.wheelbase_mm',
        'fecha_matriculacion' => 'registration_date',
    ];

    /** Campo del formulario/consulta => campo canónico de la ficha. */
    private const CANONICAL_FROM_VEHICLE = [
        'vin' => 'bastidor',
        'plate' => 'matricula',
        'registration_date' => 'fecha_matriculacion',
        'homologation_code' => 'homologacion',
        'kerb_weight' => 'tara_kg',
        'gross_weight' => 'mma_kg',
        'power_hp' => 'potencia_cv',
        'engine_cc' => 'cilindrada_cc',
        'seats' => 'plazas',
        'length_mm' => 'largo_mm',
        'width_mm' => 'ancho_mm',
        'height_mm' => 'alto_mm',
        'wheelbase_mm' => 'batalla_mm',
    ];

    /**
     * @param  array<string, mixed>  $fields  claves canónicas (las de la ficha)
     * @return array<string, array{estado: string, motivo: ?string, valor: mixed, identidad?: bool}>
     */
    public function check(array $fields, ?Vehicle $vehicle = null): array
    {
        $results = [];
        $number = fn (string $key): ?float => $this->number($fields[$key] ?? null);

        if ($this->filled($fields['bastidor'] ?? null)) {
            $results['bastidor'] = $this->checkVin((string) $fields['bastidor'], $vehicle);
        }

        if ($this->filled($fields['matricula'] ?? null)) {
            $results['matricula'] = $this->checkPlate((string) $fields['matricula'], $vehicle);
        }

        if ($this->filled($fields['homologacion'] ?? null)) {
            $ok = (bool) preg_match('/^e\d+\*[0-9A-Za-z\/*.\-]+$/i', trim((string) $fields['homologacion']));

            $results['homologacion'] = $this->result(
                $ok,
                'La homologación debe empezar por e y un número, como e9*2001/116*0051*00.',
                $fields['homologacion'],
            );
        }

        if ($this->filled($fields['tara_kg'] ?? null)) {
            $tara = $number('tara_kg');
            $mma = $number('mma_kg');
            $ok = $tara !== null && ($mma === null || $tara < $mma);

            $results['tara_kg'] = $this->result($ok, 'La tara debe ser menor que la MMA.', $fields['tara_kg']);
        }

        if ($this->filled($fields['mma_kg'] ?? null)) {
            $mma = $number('mma_kg');

            $results['mma_kg'] = $this->result($mma !== null && $mma > 0, 'La MMA no es un valor válido.', $fields['mma_kg']);
        }

        if ($this->filled($fields['potencia_kw'] ?? null)) {
            $kw = $number('potencia_kw');

            $results['potencia_kw'] = $this->result($kw !== null && $kw >= 1 && $kw <= 2000, 'La potencia en kW no es un valor válido.', $fields['potencia_kw']);
        }

        if ($this->filled($fields['potencia_cv'] ?? null)) {
            $cv = $number('potencia_cv');
            $kw = $number('potencia_kw');
            $ok = $cv !== null && $cv >= 1 && $cv <= 3000;
            $motivo = 'La potencia en CV no es un valor válido.';

            if ($ok && $kw !== null) {
                $expected = $kw * 1.36;

                if (abs($cv - $expected) > max($expected * 0.03, 0.5)) {
                    $results['potencia_cv'] = [
                        'estado' => self::DUDOSO,
                        'motivo' => 'Los CV no cuadran con los kW: '.$this->formatNumber($kw).' kW × 1,36 = '.$this->formatNumber($expected).' CV.',
                        'valor' => $fields['potencia_cv'],
                    ];
                }
            }

            if (! isset($results['potencia_cv'])) {
                $results['potencia_cv'] = $this->result($ok, $motivo, $fields['potencia_cv']);
            }
        }

        if ($this->filled($fields['cilindrada_cc'] ?? null)) {
            $cc = $number('cilindrada_cc');

            $results['cilindrada_cc'] = $this->result($cc !== null && $cc >= 50 && $cc <= 10000, 'La cilindrada no es un valor válido.', $fields['cilindrada_cc']);
        }

        if ($this->filled($fields['plazas'] ?? null)) {
            $seats = $number('plazas');

            $results['plazas'] = $this->result($seats !== null && $seats >= 1 && $seats <= 9 && floor($seats) === $seats, 'Las plazas deben estar entre 1 y 9.', $fields['plazas']);
        }

        $measures = [
            'largo_mm' => [1500, 7000, 'El largo no es un valor válido.'],
            'ancho_mm' => [1000, 3000, 'El ancho no es un valor válido.'],
            'alto_mm' => [1000, 4000, 'El alto no es un valor válido.'],
        ];

        foreach ($measures as $key => [$min, $max, $motivo]) {
            if ($this->filled($fields[$key] ?? null)) {
                $value = $number($key);

                $results[$key] = $this->result($value !== null && $value >= $min && $value <= $max, $motivo, $fields[$key]);
            }
        }

        if ($this->filled($fields['batalla_mm'] ?? null)) {
            $batalla = $number('batalla_mm');
            $largo = $number('largo_mm');
            $ok = $batalla !== null && $batalla >= 1000 && $batalla <= 5000;
            $motivo = 'La batalla no es un valor válido.';

            if ($ok && $largo !== null && $batalla >= $largo) {
                $ok = false;
                $motivo = 'La batalla debe ser menor que el largo.';
            }

            $results['batalla_mm'] = $this->result($ok, $motivo, $fields['batalla_mm']);
        }

        if ($this->filled($fields['fecha_matriculacion'] ?? null)) {
            $results['fecha_matriculacion'] = $this->checkDate((string) $fields['fecha_matriculacion']);
        }

        return $results;
    }

    /**
     * Convierte los datos validados del alta/edición de un coche en campos canónicos.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function canonicalFromVehicle(array $data): array
    {
        $canonical = [];
        $specs = is_array($data['specs'] ?? null) ? $data['specs'] : [];

        foreach (self::CANONICAL_FROM_VEHICLE as $from => $to) {
            $value = array_key_exists($from, $data) ? $data[$from] : ($specs[$from] ?? null);

            if ($value !== null && $value !== '') {
                $canonical[$to] = $value;
            }
        }

        return $canonical;
    }

    /**
     * Convierte la respuesta de la consulta por matrícula/bastidor en campos canónicos.
     *
     * @param  array<string, mixed>  $lookup
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function canonicalFromLookup(array $lookup, array $input = []): array
    {
        $canonical = [];

        foreach (self::CANONICAL_FROM_VEHICLE as $from => $to) {
            $value = $lookup[$from] ?? $input[$from] ?? null;

            if ($value !== null && $value !== '') {
                $canonical[$to] = $value;
            }
        }

        if (isset($lookup['power_hp']) && ! isset($canonical['potencia_cv'])) {
            $canonical['potencia_cv'] = $lookup['power_hp'];
        }

        return $canonical;
    }

    /**
     * @param  array<string, mixed>  $results
     * @return array<int, string>
     */
    public function optionsFor(array $results): array
    {
        return array_keys(array_filter($results, fn (array $result) => $result['estado'] === self::DUDOSO));
    }

    public function fieldForVehicle(string $canonical): string
    {
        return self::VEHICLE_FIELDS[$canonical] ?? $canonical;
    }

    private function checkVin(string $value, ?Vehicle $vehicle): array
    {
        $vin = strtoupper(preg_replace('/[\s\-]+/', '', trim($value)) ?? '');

        if (! preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin)) {
            return $this->result(false, 'El bastidor debe tener 17 caracteres y no puede llevar I, O ni Q.', $value);
        }

        if ($vehicle !== null && filled($vehicle->vin) && $vin !== strtoupper(trim((string) $vehicle->vin))) {
            return [
                'estado' => self::DUDOSO,
                'motivo' => "El bastidor ({$vin}) no es el de este coche ({$vehicle->vin}).",
                'valor' => $vin,
                'identidad' => true,
            ];
        }

        return ['estado' => self::OK, 'motivo' => null, 'valor' => $vin];
    }

    private function checkPlate(string $value, ?Vehicle $vehicle): array
    {
        $plate = strtoupper(preg_replace('/[\s\-\.]+/', '', trim($value)) ?? '');

        $current = (bool) preg_match('/^\d{4}[A-Z]{3}$/', $plate);
        $provincial = (bool) preg_match('/^[A-Z]{1,2}\d{4}[A-Z]{1,2}$/', $plate);
        $special = (bool) preg_match('/^(?:[EHPCRST]\d{4}[A-Z]{2}|(?:CD|CC|OI)\d{4}[A-Z]{0,2})$/', $plate);

        if (! $current && ! $provincial && ! $special) {
            if (preg_match('/^[A-Z0-9]{4,10}$/', $plate)) {
                $result = [
                    'estado' => self::DUDOSO,
                    'motivo' => 'No parece una matrícula española. Revisa que sea la correcta.',
                    'valor' => $plate,
                ];
            } else {
                $result = $this->result(false, 'La matrícula no tiene un formato válido.', $value);
            }
        } else {
            $result = ['estado' => self::OK, 'motivo' => null, 'valor' => $plate];
        }

        if ($vehicle !== null && filled($vehicle->plate) && $plate !== Vehicle::normalizePlate((string) $vehicle->plate)) {
            return [
                'estado' => self::DUDOSO,
                'motivo' => "La matrícula ({$plate}) no es la de este coche ({$vehicle->plate}).",
                'valor' => $plate,
                'identidad' => true,
            ];
        }

        return $result;
    }

    private function checkDate(string $value): array
    {
        $value = trim($value);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $this->result(false, 'La fecha de matriculación no tiene un formato válido.', $value);
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return $this->result(false, 'La fecha de matriculación no existe.', $value);
        }

        if ($value < '1900-01-01' || $value > now()->toDateString()) {
            return $this->result(false, 'La fecha de matriculación debe estar entre 1900 y hoy.', $value);
        }

        return ['estado' => self::OK, 'motivo' => null, 'valor' => $value];
    }

    private function result(bool $ok, string $motivo, mixed $value): array
    {
        return $ok
            ? ['estado' => self::OK, 'motivo' => null, 'valor' => $value]
            : ['estado' => self::NO_VALIDO, 'motivo' => $motivo, 'valor' => $value];
    }

    private function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));

            return is_numeric($value) ? (float) $value : null;
        }

        return null;
    }

    private function filled(mixed $value): bool
    {
        return $value !== null && $value !== '' && ! (is_string($value) && trim($value) === '');
    }

    private function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
    }
}
