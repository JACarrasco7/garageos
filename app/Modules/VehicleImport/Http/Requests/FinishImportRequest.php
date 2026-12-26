<?php

namespace App\Modules\VehicleImport\Http\Requests;

use App\Modules\Vehicle\Http\Requests\Concerns\HandlesVehicleInput;
use Illuminate\Foundation\Http\FormRequest;

class FinishImportRequest extends FormRequest
{
    use HandlesVehicleInput;

    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->route('import'));
    }

    public function rules(): array
    {
        return [
            'plate' => ['required', 'string', 'max:10'],
            'vin' => ['nullable', 'string', 'size:17', 'unique:vehicles,vin'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'registration_date' => ['nullable', 'date', 'before_or_equal:today'],
            'fuel_type' => $this->fuelTypeRules(),
            'current_km' => ['required', 'integer', 'min:0', 'max:2000000'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'vin.size' => 'El bastidor tiene 17 caracteres.',
            'vin.unique' => 'Ese bastidor ya está en GarageOS.',
        ];
    }
}
