<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateItvSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'itv_is_turismo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'itv_is_turismo.required' => 'Indica si el vehículo es un turismo particular.',
        ];
    }
}
