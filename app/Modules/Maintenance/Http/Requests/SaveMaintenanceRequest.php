<?php

namespace App\Modules\Maintenance\Http\Requests;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\MaintenancePhoto;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Vehicle\Http\Requests\Concerns\ChecksKmConfirmation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveMaintenanceRequest extends FormRequest
{
    use ChecksKmConfirmation;

    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle') ?? $this->route('entry')->vehicle;

        return Gate::allows('update', $vehicle->garage);
    }

    public function rules(): array
    {
        $vehicle = $this->route('vehicle') ?? $this->route('entry')->vehicle;
        $entry = $this->route('entry');

        return [
            'type' => ['required', Rule::in(MaintenanceEntry::TYPES)],
            'issue_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicle_issues', 'id')->where(function ($query) use ($vehicle, $entry) {
                    $query->where('vehicle_id', $vehicle->id)
                        ->where(function ($query) use ($entry) {
                            $query->whereNull('closed_at');

                            if ($entry) {
                                $query->orWhere('maintenance_entry_id', $entry->id);
                            }
                        });
                }),
            ],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'km_at_service' => ['required', 'integer', 'min:0', 'max:9999999'],
            'service_date' => ['required', 'date', 'before_or_equal:today'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'workshop_id' => ['nullable', 'integer', Rule::exists('workshops', 'id')->where('is_verified', true)],
            'photos' => ['nullable', 'array', 'max:'.MaintenancePhoto::MAX_PER_ENTRY],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
            'next_date' => ['nullable', 'date', 'after:today'],
            'next_km' => ['nullable', 'integer', 'gt:km_at_service', 'max:2000000'],
            'remove_invoice' => ['sometimes', 'boolean'],
            'confirmar_km' => ['sometimes', 'boolean'],
            'quote_id' => [
                'nullable',
                'integer',
                Rule::exists('workshop_quotes', 'id')->where(function ($query) use ($vehicle, $entry) {
                    $query->where('user_id', $this->user()?->id)
                        ->where('status', WorkshopQuote::STATUS_ACCEPTED);

                    if ($entry === null) {
                        $query->where('vehicle_id', $vehicle->id);
                    }
                }),
            ],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $entry = $this->route('entry');
            $vehicle = $this->route('vehicle') ?? $entry?->vehicle;

            if ($vehicle === null) {
                return;
            }

            $km = $this->filled('km_at_service') ? $this->integer('km_at_service') : null;

            if ($entry !== null && (int) $entry->km_at_service === $km) {
                return;
            }

            $date = $this->filled('service_date') ? (string) $this->input('service_date') : null;
            $this->checkKmConfirmation($validator, 'km_at_service', $vehicle, $km, $date);
        }];
    }

    public function messages(): array
    {
        return [
            'service_date.before_or_equal' => 'La fecha no puede ser futura.',
            'photos.max' => 'Caben '.MaintenancePhoto::MAX_PER_ENTRY.' fotos por trabajo.',
            'photos.*.max' => 'Cada foto puede ocupar hasta 20 MB.',
            'photos.*.image' => 'Eso no es una foto.',
            'next_date.after' => 'Tiene que ser una fecha futura.',
            'next_km.gt' => 'Tienen que ser más km que los de este trabajo.',
            'issue_id.exists' => 'Esa avería no está abierta o no es de este coche.',
            'quote_id.exists' => 'Ese presupuesto ya no se puede apuntar en el historial.',
        ];
    }
}
