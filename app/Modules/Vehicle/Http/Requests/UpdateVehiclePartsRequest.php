<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\VehicleParts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateVehiclePartsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Vehicle $vehicle */
        $vehicle = $this->route('vehicle');

        return Gate::allows('update', $vehicle);
    }

    /**
     * En España se escribe con coma y en la base de datos se guarda con punto.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (VehicleParts::NUMERIC_FIELDS as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $normalized[$field] = str_replace(',', '.', trim($value));
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        return [
            'oil_spec' => ['nullable', 'string', 'max:120'],
            'oil_liters' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'filter_oil' => ['nullable', 'string', 'max:100'],
            'filter_air' => ['nullable', 'string', 'max:100'],
            'filter_cabin' => ['nullable', 'string', 'max:100'],
            'filter_fuel' => ['nullable', 'string', 'max:100'],
            'tire_front' => ['nullable', 'string', 'max:80'],
            'tire_rear' => ['nullable', 'string', 'max:80'],
            'pressure_front' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'pressure_rear' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'battery_ah' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'battery_cranking_amps' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'wipers' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'oil_spec' => 'especificación del aceite',
            'oil_liters' => 'litros de aceite',
            'filter_oil' => 'filtro de aceite',
            'filter_air' => 'filtro de aire',
            'filter_cabin' => 'filtro de habitáculo',
            'filter_fuel' => 'filtro de combustible',
            'tire_front' => 'neumáticos delanteros',
            'tire_rear' => 'neumáticos traseros',
            'pressure_front' => 'presión delantera',
            'pressure_rear' => 'presión trasera',
            'battery_ah' => 'batería (Ah)',
            'battery_cranking_amps' => 'arranque (A)',
            'wipers' => 'escobillas',
            'notes' => 'notas',
        ];
    }
}
