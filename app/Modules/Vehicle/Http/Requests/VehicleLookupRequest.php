<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;

class VehicleLookupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('plate'))) {
            $plate = Vehicle::normalizePlate($this->input('plate'));
            $this->merge(['plate' => $plate === '' ? null : $plate]);
        }

        if (is_string($this->input('vin'))) {
            $vin = strtoupper(trim($this->input('vin')));
            $this->merge(['vin' => $vin === '' ? null : $vin]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'plate' => ['nullable', 'required_without:vin', 'string', 'max:10'],
            'vin' => ['nullable', 'required_without:plate', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plate.required_without' => 'Escribe la matrícula o el bastidor.',
            'vin.required_without' => 'Escribe la matrícula o el bastidor.',
            'vin.regex' => 'El bastidor debe tener 17 caracteres y no puede llevar I, O ni Q.',
        ];
    }
}
