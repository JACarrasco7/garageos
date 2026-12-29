<?php

namespace App\Modules\Vehicle\Models;

use App\Enums\FuelType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EngineVariant extends Model
{
    use HasFactory;

    public const SOURCES = ['dgt', 'boe'];

    protected $fillable = [
        'brand',
        'model',
        'commercial_name',
        'fuel_type',
        'engine_cc',
        'power_kw',
        'co2',
        'year_from',
        'year_to',
        'source',
        'source_ref',
        'registrations',
        'year_counts',
    ];

    protected $casts = [
        'fuel_type' => FuelType::class,
        'engine_cc' => 'integer',
        'power_kw' => 'float',
        'co2' => 'integer',
        'year_from' => 'integer',
        'year_to' => 'integer',
        'registrations' => 'integer',
        'year_counts' => 'array',
    ];
}
