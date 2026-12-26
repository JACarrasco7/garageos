<?php

namespace App\Modules\Maintenance\Http\Requests;

use App\Modules\Maintenance\Models\MaintenanceInterval;
use App\Modules\Maintenance\Support\MaintenancePlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveMaintenancePlanItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle');

        return $vehicle !== null && Gate::allows('update', $vehicle);
    }

    public function rules(): array
    {
        /** @var MaintenanceInterval|null $item */
        $item = $this->route('interval');
        $vehicle = $this->route('vehicle');
        $type = $item?->type ?? $this->input('type');

        $rules = [
            'interval_km' => ['nullable', 'integer', 'min:100', 'max:500000', 'required_without:interval_months'],
            'interval_months' => ['nullable', 'integer', 'min:1', 'max:240', 'required_without:interval_km'],
            'name' => ['nullable', 'string', 'max:80', Rule::requiredIf(fn () => $type === 'otra')],
        ];

        if ($type === 'otra') {
            $rules['name'][] = Rule::unique('maintenance_intervals', 'name')
                ->where(fn ($query) => $query->where('vehicle_id', $vehicle->id)->where('type', 'otra'))
                ->ignore($item?->id);
        }

        if (! $item) {
            $rules['type'] = ['required', Rule::in(MaintenancePlan::TASK_TYPES)];

            if ($type !== 'otra') {
                $rules['type'][] = Rule::unique('maintenance_intervals', 'type')
                    ->where(fn ($query) => $query->where('vehicle_id', $vehicle->id));
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'interval_km.required_without' => 'Pon cada cuántos km o cada cuántos meses.',
            'interval_months.required_without' => 'Pon cada cuántos km o cada cuántos meses.',
            'interval_km.min' => 'Los km tienen que ser al menos 100.',
            'interval_months.min' => 'Los meses tienen que ser al menos 1.',
            'name.required' => 'Ponle un nombre a la tarea.',
            'name.unique' => 'Ya tienes una tarea con ese nombre.',
            'type.unique' => 'Esa tarea ya está en el plan.',
            'type.required' => 'Elige una tarea.',
            'type.in' => 'Esa tarea no existe.',
        ];
    }
}
