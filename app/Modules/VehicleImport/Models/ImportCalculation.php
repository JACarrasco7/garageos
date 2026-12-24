<?php

namespace App\Modules\VehicleImport\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportCalculation extends Model
{
    protected $fillable = [
        'user_id',
        'label',
        'brand',
        'model',
        'year',
        'purchase_price',
        'co2_emissions',
        'is_new',
        'province',
        'locality',
        'origin_location',
        'transport_mode',
        'transport_km',
        'scrape_status',
        'scraped_data',
        'scrape_error',
        'catalog_price_estimated',
        'fiscal_value',
        'depreciation_factor',
        'iedmt_amount',
        'iedmt_rate',
        'tax_type',
        'tax_rate',
        'tax_amount',
        'ivtm_amount',
        'homologation_cost',
        'transport_cost',
        'seguro_cost',
        'fixed_costs_total',
        'estimated_days',
        'market_avg_price',
        'market_comparison',
        'opportunity_score',
        'total_taxes',
        'total_landed',
        'breakdown',
    ];

    protected $casts = [
        'is_new' => 'boolean',
        'purchase_price' => 'decimal:2',
        'catalog_price_estimated' => 'decimal:2',
        'fiscal_value' => 'decimal:2',
        'depreciation_factor' => 'decimal:4',
        'iedmt_amount' => 'decimal:2',
        'iedmt_rate' => 'decimal:4',
        'tax_rate' => 'decimal:4',
        'tax_amount' => 'decimal:2',
        'ivtm_amount' => 'decimal:2',
        'homologation_cost' => 'decimal:2',
        'transport_cost' => 'decimal:2',
        'seguro_cost' => 'decimal:2',
        'fixed_costs_total' => 'decimal:2',
        'total_taxes' => 'decimal:2',
        'total_landed' => 'decimal:2',
        'transport_km' => 'integer',
        'estimated_days' => 'integer',
        'opportunity_score' => 'integer',
        'breakdown' => 'array',
        'scraped_data' => 'array',
        'market_comparison' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getDisplayNameAttribute(): string
    {
        if ($this->label) {
            return $this->label;
        }

        $parts = array_filter([$this->brand, $this->model]);
        $name = $parts ? implode(' ', $parts) : 'Cálculo';

        return $this->year
            ? "{$name} ({$this->year})"
            : $name;
    }
}
