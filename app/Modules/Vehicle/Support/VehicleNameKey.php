<?php

namespace App\Modules\Vehicle\Support;

use Illuminate\Support\Str;

final class VehicleNameKey
{
    /**
     * Clave para casar nombres sin mayúsculas, acentos ni espacios de más.
     */
    public static function of(?string $value): string
    {
        return Str::of((string) $value)->ascii()->lower()->squish()->value();
    }
}
