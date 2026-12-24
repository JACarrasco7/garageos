<?php

namespace App\Modules\VehicleImport\Http\Requests;

use App\Modules\VehicleImport\Services\IedmtCalculatorService;
use Illuminate\Foundation\Http\FormRequest;

class StoreImportCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $service = app(IedmtCalculatorService::class);
        $provinces = array_keys($service->provinces());

        $purchasePriceRules = $this->has('scrape_url')
            ? ['nullable', 'numeric', 'min:1', 'max:9999999.99']
            : ['required', 'numeric', 'min:1', 'max:9999999.99'];

        return [
            'label' => ['nullable', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 1)],
            'purchase_price' => $purchasePriceRules,
            'co2_emissions' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_new' => ['nullable', 'boolean'],
            'province' => ['nullable', 'string', 'in:'.implode(',', $provinces)],
            'locality' => ['nullable', 'string', 'max:120'],
            'origin_location' => ['nullable', 'string', 'max:60'],
            'transport_mode' => ['nullable', 'string', 'in:self,truck'],
            'transport_km' => ['nullable', 'integer', 'min:100', 'max:5000'],
            'transport_cost' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'scrape_url' => ['nullable', 'url', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'purchase_price.required' => 'Indica el precio de compra del vehículo.',
            'co2_emissions.max' => 'Las emisiones CO₂ no pueden superar 1000 g/km.',
        ];
    }
}
