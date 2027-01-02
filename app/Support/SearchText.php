<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Comparación de texto sin tildes ni mayúsculas, válida en PostgreSQL y SQLite.
 */
final class SearchText
{
    private const ESCAPE = '!';

    /** @var array<string, string>|null */
    private static ?array $accents = null;

    public static function normalize(?string $value): string
    {
        return Str::lower(Str::ascii((string) $value));
    }

    /**
     * Expresión SQL portable que quita las tildes y pasa a minúsculas una columna.
     */
    public static function column(string $column): string
    {
        $expression = $column;

        foreach (self::accents() as $accent => $plain) {
            $expression = "REPLACE({$expression}, '{$accent}', '{$plain}')";
        }

        return "LOWER({$expression})";
    }

    public static function like(string $column): string
    {
        return self::column($column)." LIKE ? ESCAPE '".self::ESCAPE."'";
    }

    public static function likePattern(?string $term): string
    {
        $escaped = str_replace(
            [self::ESCAPE, '%', '_'],
            [self::ESCAPE.self::ESCAPE, self::ESCAPE.'%', self::ESCAPE.'_'],
            self::normalize($term),
        );

        return '%'.$escaped.'%';
    }

    /** @return array<string, string> */
    private static function accents(): array
    {
        if (self::$accents !== null) {
            return self::$accents;
        }

        self::$accents = [];

        foreach (range(0xC0, 0xFF) as $code) {
            $char = mb_chr($code, 'UTF-8');
            $plain = strtolower(Str::ascii($char));

            if (preg_match('/^[a-z]+$/', $plain)) {
                self::$accents[$char] = $plain;
            }
        }

        return self::$accents;
    }
}
