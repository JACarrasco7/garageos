<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Clave, expresión SQL y dirección de la página de un modelo (marca + modelo).
 */
final class VehicleModelPage
{
    /** @var array<string, string>|null */
    private static ?array $accents = null;

    public static function url(?string $brand, ?string $model): ?string
    {
        if (blank($brand) || blank($model)) {
            return null;
        }

        return route('models.show', [
            'brand' => Str::slug($brand),
            'model' => Str::slug($model),
        ]);
    }

    /**
     * La misma forma para la dirección y para el texto guardado: minúsculas, sin acentos y con guiones.
     */
    public static function key(?string $value): string
    {
        return Str::slug((string) $value);
    }

    /**
     * Expresión SQL portable para casar una columna de marca o modelo con key().
     */
    public static function column(string $column): string
    {
        $expression = $column;

        foreach (self::accents() as $accent => $plain) {
            $expression = "REPLACE({$expression}, '{$accent}', '{$plain}')";
        }

        return "REPLACE(LOWER(TRIM({$expression})), ' ', '-')";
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
