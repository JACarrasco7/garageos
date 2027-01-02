<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Http\Requests\Concerns\HandlesVehicleInput;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRequest extends FormRequest
{
    use HandlesVehicleInput;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'garage_id' => ['nullable', ...$this->ownGarageRule()],
            'plate' => $this->plateRules(),
            'vin' => $this->vinRules(),
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.(date('Y') + 1)],
            'fuel_type' => $this->fuelTypeRules(),
            'current_km' => ['required', 'integer', 'min:0', 'max:9999999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            ...$this->detailRules(),
            ...$this->specRules(),
            ...$this->dataOriginRules(),
            ...$this->confirmRules(),
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'garage_id.exists' => 'Ese garaje no es tuyo.',
            'vin.regex' => 'El bastidor debe tener 17 caracteres y no puede llevar I, O ni Q.',
            'vin.unique' => 'Este número de bastidor ya está registrado.',
            'current_km.max' => 'Los kilómetros no pueden pasar de 9.999.999.',
            'year.min' => 'El año de fabricación debe ser posterior a 1900.',
            'year.max' => 'El año de fabricación no puede ser futuro.',
            'fuel_type.enum' => 'El tipo de combustible no es válido.',
            'eco_label.in' => 'La etiqueta medioambiental no es válida.',
            'emissions_co2.max' => 'Las emisiones de CO₂ no pueden superar 500 g/km.',
            'official_consumption.max' => 'El consumo oficial no puede superar 50 l/100 km.',
            'registration_date.before_or_equal' => 'La fecha de matriculación no puede ser futura.',
            'specs.transmission.in' => 'La transmisión no es válida.',
            'specs.drive.in' => 'La tracción no es válida.',
            'data_origin.array' => 'El origen de los datos no es válido.',
            'data_origin.*.string' => 'El origen de los datos no es válido.',
            'data_origin.*.in' => 'El origen de los datos no es válido.',
        ];
    }
}
