<?php

namespace App\Modules\Alerts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'trigger_date' => 'fecha',
            'trigger_km' => 'kilómetros',
            'advance_days' => 'días de antelación',
            'advance_km' => 'kilómetros de antelación',
        ];
    }
}
