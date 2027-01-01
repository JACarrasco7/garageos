<?php

namespace App\Modules\Documents\Support;

use App\Modules\Maintenance\Support\InvoiceDataSanitizer;
use App\Support\Money;
use DateTimeImmutable;
use Illuminate\Support\Str;

class DocumentDataSanitizer
{
    public const MAX_KM = 9_999_999;

    public const MAX_LINES = 50;

    public const MAX_DEFECTS = 20;

    public const ITV_RESULTS = ['favorable', 'favorable_con_defectos_leves', 'desfavorable', 'negativa'];

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public function sanitize(string $type, array $raw): array
    {
        return match ($type) {
            'ficha' => $this->ficha($raw),
            'itv' => $this->itv($raw),
            default => $this->factura($raw),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function isEmpty(array $data): bool
    {
        foreach ($data as $value) {
            if (is_array($value)) {
                foreach ($value as $item) {
                    if (is_array($item)) {
                        if (array_filter($item, fn ($part) => $part !== null && $part !== '') !== []) {
                            return false;
                        }
                    } elseif ($item !== null && $item !== '') {
                        return false;
                    }
                }
            } elseif ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{fecha: ?string, km: ?int, taller: ?string, lineas: array<int, array{concepto: ?string, importe: ?float}>, importe: ?float, tipo: ?string, titulo: ?string}
     */
    private function factura(array $raw): array
    {
        $invoice = (new InvoiceDataSanitizer)->sanitize([
            'service_date' => $raw['service_date'] ?? $raw['fecha'] ?? null,
            'km_at_service' => $raw['km_at_service'] ?? $raw['km'] ?? null,
            'workshop_name' => $raw['workshop_name'] ?? $raw['taller'] ?? null,
            'cost' => $raw['cost'] ?? $raw['importe'] ?? null,
            'type' => $raw['type'] ?? $raw['tipo'] ?? null,
            'title' => $raw['title'] ?? $raw['titulo'] ?? null,
        ]);

        return [
            'fecha' => $invoice['service_date'],
            'km' => $invoice['km_at_service'],
            'taller' => $invoice['workshop_name'],
            'lineas' => $this->lines($raw['lineas'] ?? $raw['lines'] ?? null),
            'importe' => $invoice['cost'],
            'tipo' => $invoice['type'],
            'titulo' => $invoice['title'],
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function ficha(array $raw): array
    {
        return [
            'marca' => $this->text($raw['marca'] ?? null, 50),
            'modelo' => $this->text($raw['modelo'] ?? null, 80),
            'version' => $this->text($raw['version'] ?? null, 100),
            'bastidor' => $this->vin($raw['bastidor'] ?? null),
            'matricula' => $this->plate($raw['matricula'] ?? null),
            'fecha_matriculacion' => $this->date($raw['fecha_matriculacion'] ?? $raw['fecha_primera_matriculacion'] ?? null, true, null, 1900),
            'codigo_motor' => $this->text($raw['codigo_motor'] ?? null, 30),
            'cilindrada_cc' => $this->intInRange($raw['cilindrada_cc'] ?? null, 0, 20000),
            'cilindros' => $this->intInRange($raw['cilindros'] ?? null, 1, 16),
            'potencia_kw' => $this->decimal($raw['potencia_kw'] ?? null, 0, 1500),
            'potencia_cv' => $this->intInRange($raw['potencia_cv'] ?? null, 0, 3000),
            'potencia_fiscal' => $this->decimal($raw['potencia_fiscal'] ?? null, 0, 100),
            'par_nm' => $this->intInRange($raw['par_nm'] ?? null, 0, 5000),
            'cambio' => $this->transmission($raw['cambio'] ?? null),
            'traccion' => $this->drive($raw['traccion'] ?? null),
            'marchas' => $this->intInRange($raw['marchas'] ?? null, 1, 10),
            'puertas' => $this->intInRange($raw['puertas'] ?? null, 1, 6),
            'plazas' => $this->intInRange($raw['plazas'] ?? null, 1, 100),
            'homologacion' => $this->text($raw['homologacion'] ?? null, 60),
            'tara_kg' => $this->intInRange($raw['tara_kg'] ?? null, 0, 50000),
            'mma_kg' => $this->intInRange($raw['mma_kg'] ?? null, 0, 50000),
            'mma_eje_delantero_kg' => $this->intInRange($raw['mma_eje_delantero_kg'] ?? null, 0, 50000),
            'mma_eje_trasero_kg' => $this->intInRange($raw['mma_eje_trasero_kg'] ?? null, 0, 50000),
            'remolque_sin_freno_kg' => $this->intInRange($raw['remolque_sin_freno_kg'] ?? null, 0, 50000),
            'remolque_con_freno_kg' => $this->intInRange($raw['remolque_con_freno_kg'] ?? null, 0, 50000),
            'largo_mm' => $this->intInRange($raw['largo_mm'] ?? null, 0, 10000),
            'ancho_mm' => $this->intInRange($raw['ancho_mm'] ?? null, 0, 10000),
            'alto_mm' => $this->intInRange($raw['alto_mm'] ?? null, 0, 10000),
            'batalla_mm' => $this->intInRange($raw['batalla_mm'] ?? null, 0, 10000),
            'via_delantera_mm' => $this->intInRange($raw['via_delantera_mm'] ?? null, 0, 10000),
            'via_trasera_mm' => $this->intInRange($raw['via_trasera_mm'] ?? null, 0, 10000),
            'neumaticos_serie' => $this->text($raw['neumaticos_serie'] ?? null, 120),
            'neumaticos_alternativos' => $this->text($raw['neumaticos_alternativos'] ?? null, 120),
            'inspecciones' => $this->inspections($raw['inspecciones'] ?? null),
            'reformas' => $this->defects($raw['reformas'] ?? null),
        ];
    }

    /**
     * @return array<int, array{fecha: ?string, validez: ?string, resultado: ?string}>
     */
    private function inspections(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $inspections = [];

        foreach ($value as $item) {
            if (! is_array($item)) {
                continue;
            }

            $fecha = $this->date($item['fecha'] ?? null, true, null, 1900);
            $validez = $this->date($item['validez'] ?? null, false, now()->year + 10, 1900);
            $resultado = $this->text($item['resultado'] ?? null, 120);

            if ($fecha === null && $validez === null && $resultado === null) {
                continue;
            }

            $inspections[] = ['fecha' => $fecha, 'validez' => $validez, 'resultado' => $resultado];

            if (count($inspections) >= 30) {
                break;
            }
        }

        return $inspections;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{fecha: ?string, km: ?int, estacion: ?string, resultado: ?string, defectos: array<int, string>, proxima: ?string}
     */
    private function itv(array $raw): array
    {
        $fecha = $this->date($raw['fecha'] ?? null);
        $proxima = $this->date($raw['proxima'] ?? null, false, now()->year + 10);

        if ($fecha !== null && $proxima !== null && $proxima < $fecha) {
            $proxima = null;
        }

        return [
            'fecha' => $fecha,
            'km' => $this->intInRange($raw['km'] ?? null, 1, self::MAX_KM),
            'estacion' => $this->text($raw['estacion'] ?? $raw['centro'] ?? null, 150),
            'resultado' => $this->itvResult($raw['resultado'] ?? null),
            'defectos' => $this->defects($raw['defectos'] ?? null),
            'proxima' => $proxima,
        ];
    }

    /**
     * @return array<int, array{concepto: ?string, importe: ?float}>
     */
    private function lines(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $lines = [];

        foreach ($value as $item) {
            if (! is_array($item)) {
                continue;
            }

            $concepto = $this->text($item['concepto'] ?? $item['descripcion'] ?? $item['description'] ?? null, 150);
            $importe = $this->money($item['importe'] ?? $item['amount'] ?? $item['precio'] ?? null);

            if ($concepto === null && $importe === null) {
                continue;
            }

            $lines[] = ['concepto' => $concepto, 'importe' => $importe];

            if (count($lines) >= self::MAX_LINES) {
                break;
            }
        }

        return $lines;
    }

    /**
     * @return array<int, string>
     */
    private function defects(mixed $value): array
    {
        if (is_string($value)) {
            $value = [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        $defects = [];

        foreach ($value as $item) {
            $text = $this->text($item, 200);

            if ($text !== null) {
                $defects[] = $text;
            }

            if (count($defects) >= self::MAX_DEFECTS) {
                break;
            }
        }

        return $defects;
    }

    private function itvResult(mixed $value): ?string
    {
        $text = $this->normalize($value);

        if ($text === null) {
            return null;
        }

        $result = str_replace(' ', '_', $text);

        return in_array($result, self::ITV_RESULTS, true) ? $result : null;
    }

    private function date(mixed $value, bool $notFuture = true, ?int $maxYear = null, int $minYear = 1990): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        if ($notFuture && $value > now()->toDateString()) {
            return null;
        }

        if ((int) substr($value, 0, 4) < $minYear || ($maxYear !== null && (int) substr($value, 0, 4) > $maxYear)) {
            return null;
        }

        return $value;
    }

    private function vin(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $vin = strtoupper(preg_replace('/[\s\-]+/', '', trim($value)) ?? '');

        return preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin) ? $vin : null;
    }

    private function plate(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $plate = strtoupper(preg_replace('/[\s\-\.]+/', '', trim($value)) ?? '');

        return preg_match('/^[A-Z0-9]{4,10}$/', $plate) ? $plate : null;
    }

    private function intInRange(mixed $value, int $min, int $max): ?int
    {
        if (is_int($value)) {
            $int = $value;
        } elseif (is_float($value) && is_finite($value) && floor($value) === $value) {
            $int = (int) $value;
        } elseif (is_string($value) && preg_match('/^\d+$/', trim($value))) {
            $int = (int) trim($value);
        } else {
            return null;
        }

        return $int >= $min && $int <= $max ? $int : null;
    }

    /**
     * Medida tecnica de la ficha (potencia): la coma o el punto siempre son decimales.
     */
    private function decimal(mixed $value, float $min, float $max): ?float
    {
        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        if ((! is_int($value) && ! is_float($value) && ! is_string($value)) || ! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        if (! is_finite($number) || $number < $min || $number > $max) {
            return null;
        }

        return round($number, 2);
    }

    private function money(mixed $value): ?float
    {
        $amount = Money::parse($value);

        if ($amount === null || $amount < 0.01 || $amount > 99_999_999) {
            return null;
        }

        return round($amount, 2);
    }

    private function transmission(mixed $value): ?string
    {
        $text = $this->normalize($value);

        return match (true) {
            $text === 'manual' => 'manual',
            in_array($text, ['automatico', 'automatica', 'automatic', 'dsg', 'secuencial'], true) => 'automatico',
            $text === 'cvt' => 'cvt',
            default => null,
        };
    }

    private function drive(mixed $value): ?string
    {
        $text = $this->normalize($value);

        return match (true) {
            in_array($text, ['fwd', 'delantera', 'delantero', '4x2'], true) => 'fwd',
            in_array($text, ['rwd', 'trasera', 'trasero'], true) => 'rwd',
            in_array($text, ['4wd', '4x4'], true) => '4wd',
            in_array($text, ['awd', 'integral', 'total'], true) => 'awd',
            default => null,
        };
    }

    private function normalize(mixed $value): ?string
    {
        $text = $this->text($value, 40);

        return $text === null ? null : Str::lower(Str::ascii($text));
    }

    private function text(mixed $value, int $max): ?string
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            return null;
        }

        $text = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? $value);

        return $text === '' ? null : Str::limit($text, $max, '');
    }
}
