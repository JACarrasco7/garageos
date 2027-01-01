<?php

namespace App\Support;

/**
 * Lee un importe escrito a mano o devuelto por un lector de documentos:
 * acepta coma o punto decimal y separadores de miles (1.234,56 · 1,234.56 · 18.450).
 */
final class Money
{
    public static function parse(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $number = (float) $value;

            return is_finite($number) ? $number : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $text = preg_replace('/\s|\x{20AC}|eur/iu', '', trim($value)) ?? '';

        if ($text === '' || ! preg_match('/^[+-]?[\d.,]+$/', $text)) {
            return null;
        }

        $normalized = self::normalizeSeparators($text);

        if (! is_numeric($normalized)) {
            return null;
        }

        $number = (float) $normalized;

        return is_finite($number) ? $number : null;
    }

    private static function normalizeSeparators(string $text): string
    {
        $lastDot = strrpos($text, '.');
        $lastComma = strrpos($text, ',');

        if ($lastDot !== false && $lastComma !== false) {
            $decimal = $lastDot > $lastComma ? '.' : ',';
            $thousands = $decimal === '.' ? ',' : '.';

            return str_replace($decimal, '.', str_replace($thousands, '', $text));
        }

        $separator = $lastComma !== false ? ',' : ($lastDot !== false ? '.' : null);

        if ($separator === null) {
            return $text;
        }

        $parts = explode($separator, $text);
        $decimals = end($parts);
        $groups = count($parts) - 1;
        // Un primer grupo '0' (o con cero delante) nunca es de miles: '0,125' son 0,125.
        $firstGroup = $parts[0];
        $isThousands = $groups > 1 || ($groups === 1
            && strlen((string) $decimals) === 3
            && preg_match('/^[1-9]\d{0,2}$/', $firstGroup) === 1);

        return $isThousands ? str_replace($separator, '', $text) : str_replace($separator, '.', $text);
    }
}
