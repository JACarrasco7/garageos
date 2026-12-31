<?php

namespace App\Modules\Alerts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteAlertRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('rule')->vehicle->garage);
    }

    public function rules(): array
    {
        return [
            'next_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'next_date.date' => 'La próxima fecha no es válida.',
            'next_date.after_or_equal' => 'La próxima fecha tiene que ser hoy o más adelante.',
        ];
    }
}
