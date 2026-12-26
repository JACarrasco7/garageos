<?php

namespace Database\Factories\Modules\Vehicle\Models;

use App\Modules\Vehicle\Models\EngineVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class EngineVariantFactory extends Factory
{
    protected $model = EngineVariant::class;

    public function definition(): array
    {
        return [
            'brand' => 'Seat',
            'model' => 'Ibiza',
            'commercial_name' => '1.0 TSI 95 CV',
            'fuel_type' => 'gasolina',
            'engine_cc' => 999,
            'power_kw' => 70,
            'co2' => 110,
            'year_from' => 2020,
            'year_to' => null,
            'source' => 'dgt',
            'source_ref' => null,
            'registrations' => 0,
        ];
    }
}
