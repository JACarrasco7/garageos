<?php

namespace App\Modules\Alerts\Http\Requests;

use App\Modules\Alerts\Models\AlertRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAlertRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle') ?? $this->route('rule')->vehicle;

        return $this->user()->can('update', $vehicle->garage);
    }

    public function rules(): array
    {
        return [
            'trigger_date' => ['nullable', 'date'],
            'trigger_km' => ['nullable', 'integer', 'min:1', 'max:2000000'],
            'advance_days' => ['required', 'integer', 'min:0', 'max:90'],
            'advance_km' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'trigger_date' => 'la fecha',
            'trigger_km' => 'el kilometraje',
            'advance_days' => 'la antelación en días',
            'advance_km' => 'la antelación en kilómetros',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var AlertRule $rule */
            $rule = $this->route('rule');
            $hasDate = $this->filled('trigger_date');
            $hasKm = $this->filled('trigger_km');

            if ($rule->type === 'itv') {
                if (! $hasDate && $rule->trigger_date === null) {
                    $validator->errors()->add('trigger_date', 'Pon la fecha de la próxima ITV.');
                }

                return;
            }

            if (! $hasDate && ! $hasKm) {
                $validator->errors()->add('trigger_date', 'Pon una fecha o unos kilómetros.');
                $validator->errors()->add('trigger_km', 'Pon una fecha o unos kilómetros.');
            }
        }];
    }
}
