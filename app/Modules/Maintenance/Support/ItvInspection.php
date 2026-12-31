<?php

namespace App\Modules\Maintenance\Support;

use Illuminate\Support\Str;

/**
 * Resultados y defectos de una inspección de ITV, con el mismo formato que el lector de documentos.
 */
final class ItvInspection
{
    public const RESULT_FAVORABLE = 'favorable';

    public const RESULT_FAVORABLE_LIGHT = 'favorable_con_defectos_leves';

    public const RESULT_UNFAVORABLE = 'desfavorable';

    public const RESULT_NEGATIVE = 'negativa';

    public const RESULTS = [
        self::RESULT_FAVORABLE,
        self::RESULT_FAVORABLE_LIGHT,
        self::RESULT_UNFAVORABLE,
        self::RESULT_NEGATIVE,
    ];

    public const RESULT_LABELS = [
        self::RESULT_FAVORABLE => 'Favorable',
        self::RESULT_FAVORABLE_LIGHT => 'Favorable con defectos leves',
        self::RESULT_UNFAVORABLE => 'Desfavorable',
        self::RESULT_NEGATIVE => 'Negativa',
    ];

    public const DEFECT_LIGHT = 'leve';

    public const DEFECT_SERIOUS = 'grave';

    public const MAX_DEFECTS = 20;

    public const MAX_DEFECT_LENGTH = 200;

    public static function normalizeResult(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = Str::lower(Str::ascii(trim($value)));
        $text = preg_replace('/[^a-z0-9]+/', '_', $text) ?? '';
        $text = trim($text, '_');

        return match ($text) {
            'favorable', 'apto', 'favorable_sin_defectos' => self::RESULT_FAVORABLE,
            'favorable_con_defectos_leves', 'favorable_con_defectos', 'favorable_defectos_leves' => self::RESULT_FAVORABLE_LIGHT,
            'desfavorable', 'no_favorable' => self::RESULT_UNFAVORABLE,
            'negativa', 'negativo' => self::RESULT_NEGATIVE,
            default => null,
        };
    }

    public static function resultLabel(?string $result): ?string
    {
        if ($result === null || trim($result) === '') {
            return null;
        }

        $normalized = self::normalizeResult($result);

        return self::RESULT_LABELS[$normalized] ?? Str::ucfirst(trim($result));
    }

    public static function isUnfavorable(?string $result): bool
    {
        return in_array(self::normalizeResult($result), [self::RESULT_UNFAVORABLE, self::RESULT_NEGATIVE], true);
    }

    /**
     * @param  array<int, mixed>  $light
     * @param  array<int, mixed>  $serious
     * @return array<int, array{tipo: string, texto: string}>
     */
    public static function defectsFromLines(array $light, array $serious): array
    {
        return self::cleanDefects([
            ...array_map(fn ($text) => ['tipo' => self::DEFECT_LIGHT, 'texto' => $text], $light),
            ...array_map(fn ($text) => ['tipo' => self::DEFECT_SERIOUS, 'texto' => $text], $serious),
        ]);
    }

    /**
     * Un lector devuelve una lista plana; el resultado decide si son leves o graves.
     *
     * @param  array<int, mixed>  $defects
     * @return array<int, array{tipo: string, texto: string}>
     */
    public static function defectsFromFlat(array $defects, ?string $result): array
    {
        $type = self::isUnfavorable($result) ? self::DEFECT_SERIOUS : self::DEFECT_LIGHT;

        return self::cleanDefects(array_map(fn ($text) => ['tipo' => $type, 'texto' => $text], $defects));
    }

    /**
     * @return array{leves: array<int, string>, graves: array<int, string>}
     */
    public static function defectsBySeverity(mixed $stored): array
    {
        $grouped = ['leves' => [], 'graves' => []];

        if (! is_array($stored)) {
            return $grouped;
        }

        foreach ($stored as $defect) {
            if (! is_array($defect)) {
                continue;
            }

            $text = trim((string) ($defect['texto'] ?? ''));
            if ($text === '') {
                continue;
            }

            $key = ($defect['tipo'] ?? self::DEFECT_LIGHT) === self::DEFECT_SERIOUS ? 'graves' : 'leves';
            $grouped[$key][] = $text;
        }

        return $grouped;
    }

    /**
     * @param  array<int, mixed>  $defects
     * @return array<int, array{tipo: string, texto: string}>
     */
    private static function cleanDefects(array $defects): array
    {
        $clean = [];

        foreach ($defects as $defect) {
            if (! is_array($defect)) {
                continue;
            }

            $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim((string) ($defect['texto'] ?? ''))) ?? '';
            $text = trim($text);

            if ($text === '') {
                continue;
            }

            $clean[] = [
                'tipo' => ($defect['tipo'] ?? self::DEFECT_LIGHT) === self::DEFECT_SERIOUS ? self::DEFECT_SERIOUS : self::DEFECT_LIGHT,
                'texto' => Str::limit($text, self::MAX_DEFECT_LENGTH, ''),
            ];

            if (count($clean) >= self::MAX_DEFECTS) {
                break;
            }
        }

        return $clean;
    }
}
