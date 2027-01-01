<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Texto técnico para enseñar en el panel sin correos, claves ni saltos de línea.
 */
final class SafeText
{
    public static function clean(string $text, int $limit = 300): string
    {
        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[correo]', $text) ?? $text;
        $text = preg_replace('/\b(?:sk|pk|or|key|token|bearer)[-_a-z0-9]{16,}\b/i', '[clave]', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return Str::limit(trim($text), $limit);
    }

    public static function firstLine(string $text, int $limit = 300): string
    {
        $line = strtok($text, "\r\n");
        $line = $line === false ? '' : $line;

        return self::clean($line, $limit);
    }
}
