<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Http\Requests\Concerns\HandlesVehicleInput;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVehicleRequest extends FormRequest
{
    use HandlesVehicleInput;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'garage_id' => ['required', ...$this->ownGarageRule()],
            'plate' => $this->plateRules($this->route('vehicle')),
            'vin' => $this->vinRules($this->route('vehicle')),
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'fuel_type' => $this->fuelTypeRules(),
            ...$this->detailRules(),
            'current_km' => ['required', 'integer', 'min:0', 'max:9999999'],
            ...$this->specRules(),
            ...$this->dataOriginRules(),
            ...$this->confirmRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'garage_id.exists' => 'Ese garaje no es tuyo.',
            'vin.regex' => 'El bastidor debe tener 17 caracteres y no puede llevar I, O ni Q.',
            'vin.unique' => 'Este número de bastidor ya está registrado.',
            'current_km.max' => 'Los kilómetros no pueden pasar de 9.999.999.',
            'emissions_co2.max' => 'Las emisiones de CO₂ no pueden superar 500 g/km.',
            'official_consumption.max' => 'El consumo oficial no puede superar 50 l/100 km.',
            'data_origin.array' => 'El origen de los datos no es válido.',
            'data_origin.*.string' => 'El origen de los datos no es válido.',
            'data_origin.*.in' => 'El origen de los datos no es válido.',
        ];
    }
}
