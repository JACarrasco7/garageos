<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\TechnicalSheet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateVehicleSpecsRequest extends FormRequest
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
        $value = $this->input('fiscal_power');

        if (is_string($value)) {
            $this->merge(['fiscal_power' => str_replace(',', '.', trim($value))]);
        }
    }

    public function rules(): array
    {
        return TechnicalSheet::rules();
    }

    public function attributes(): array
    {
        return TechnicalSheet::attributes();
    }
}
