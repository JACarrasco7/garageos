<?php

namespace App\Modules\Maintenance\Http\Requests;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Vehicle\Support\KmConfirmation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveBulkMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'entries' => ['required', 'array', 'max:50'],
            'entries.*.type' => ['required', Rule::in(MaintenanceEntry::TYPES)],
            'entries.*.title' => ['required', 'string', 'max:150'],
            'entries.*.service_date' => ['required', 'date', 'before_or_equal:today'],
            'entries.*.km_at_service' => ['required', 'integer', 'min:0', 'max:9999999'],
            'entries.*.cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'confirmar_km' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->boolean('confirmar_km')) {
                return;
            }

            $vehicle = $this->route('vehicle');

            foreach ((array) $this->input('entries', []) as $index => $entry) {
                $message = KmConfirmation::messageFor(
                    $vehicle,
                    isset($entry['km_at_service']) ? (int) $entry['km_at_service'] : null,
                    $entry['service_date'] ?? null,
                );

                if ($message !== null) {
                    $validator->errors()->add("entries.{$index}.km_at_service", $message);
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'entries.*.title.required' => 'Pon qué se hizo.',
            'entries.*.service_date.required' => 'Falta la fecha.',
            'entries.*.service_date.before_or_equal' => 'La fecha no puede ser futura.',
            'entries.*.km_at_service.required' => 'Faltan los km.',
        ];
    }
}
