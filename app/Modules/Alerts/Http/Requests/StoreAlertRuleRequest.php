<?php

namespace App\Modules\Alerts\Http\Requests;

use App\Modules\Alerts\Models\AlertRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAlertRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(AlertRule::EXTRA_TYPES)],
            'label' => ['nullable', 'required_if:type,custom', 'string', 'max:80'],
            'trigger_date' => ['nullable', 'required_without:trigger_km', 'date'],
            'trigger_km' => ['nullable', 'integer', 'min:1', 'max:2000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'label.required_if' => 'Ponle un nombre al aviso.',
            'trigger_date.required_without' => 'Pon una fecha o unos kilómetros.',
        ];
    }
}
