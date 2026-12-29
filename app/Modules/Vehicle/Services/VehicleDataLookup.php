<?php

namespace App\Modules\Vehicle\Services;

/**
 * Consulta de pago que, a partir de una matrícula o un bastidor, devuelve
 * los campos conocidos del coche. Los proveedores reales se conectan aquí.
 */
interface VehicleDataLookup
{
    /**
     * @return array<string, mixed>|null Campos del coche (brand, model, year, fuel_type, engine_cc, power_hp, emissions_co2) o null si no hay datos.
     */
    public function lookup(?string $plate, ?string $vin): ?array;
}
