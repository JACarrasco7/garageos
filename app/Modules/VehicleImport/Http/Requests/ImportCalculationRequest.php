<?php

namespace App\Modules\VehicleImport\Http\Requests;

use App\Modules\VehicleImport\Services\RegistrationTaxCalculator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportCalculationRequest extends FormRequest
{
    public const COSTS = [
        'transporte' => 'Transporte o viaje',
        'matricula_temporal' => 'Matrícula temporal y seguro del viaje',
        'itv' => 'ITV de importación',
        'gestoria' => 'Gestoría',
        'dgt' => 'Tasas de la DGT',
        'placas' => 'Placas',
        'ivtm' => 'Impuesto de circulación',
        'itp' => 'Impuesto de transmisiones',
        'otros' => 'Otros',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:120'],
            'purchase_price' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'table_price' => ['nullable', 'numeric', 'min:1', 'max:9999999'],
            'first_registration' => ['nullable', 'required_with:table_price', 'date', 'before_or_equal:today', 'after:1950-01-01'],
            'co2' => ['nullable', 'required_with:table_price', 'integer', 'min:0', 'max:1000'],
            'region' => ['required', Rule::in(array_keys(RegistrationTaxCalculator::regions()))],
            'own_rate' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'costs' => ['array:'.implode(',', array_keys(self::COSTS))],
            'costs.*' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_registration.required_with' => 'Hace falta para calcular el impuesto.',
            'co2.required_with' => 'Hace falta para calcular el impuesto.',
        ];
    }

    public function attributes(): array
    {
        return [
            'purchase_price' => 'precio de compra',
            'table_price' => 'precio de las tablas',
            'first_registration' => 'primera matriculación',
            'region' => 'comunidad',
        ];
    }
}
