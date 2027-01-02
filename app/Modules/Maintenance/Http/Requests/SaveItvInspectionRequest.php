<?php

namespace App\Modules\Maintenance\Http\Requests;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Support\ItvInspection;
use App\Modules\Vehicle\Http\Requests\Concerns\ChecksKmConfirmation;
use App\Modules\Vehicle\Support\KmTimeline;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveItvInspectionRequest extends FormRequest
{
    use ChecksKmConfirmation;

    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'service_date' => ['required', 'date', 'before_or_equal:today'],
            'km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'station' => ['nullable', 'string', 'max:150'],
            'result' => ['required', Rule::in(ItvInspection::RESULTS)],
            'defectos_leves' => ['nullable', 'array', 'max:'.ItvInspection::MAX_DEFECTS],
            'defectos_leves.*' => ['nullable', 'string', 'max:'.ItvInspection::MAX_DEFECT_LENGTH],
            'defectos_graves' => ['nullable', 'array', 'max:'.ItvInspection::MAX_DEFECTS],
            'defectos_graves.*' => ['nullable', 'string', 'max:'.ItvInspection::MAX_DEFECT_LENGTH],
            'next_date' => ['nullable', 'date', 'after:service_date'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,heic,heif', 'max:10240'],
            'confirmar_km' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'service_date.required' => 'Falta la fecha de la inspección.',
            'service_date.before_or_equal' => 'La fecha no puede ser futura.',
            'result.required' => 'Indica el resultado de la inspección.',
            'result.in' => 'El resultado no es válido.',
            'next_date.after' => 'La próxima ITV tiene que ser posterior a esta inspección.',
            'document.mimes' => 'Solo vale una foto (JPG, PNG, WEBP o HEIC) o un PDF.',
            'document.max' => 'El archivo puede ocupar hasta 10 MB.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $vehicle = $this->route('vehicle');
            $date = CarbonImmutable::parse($this->input('service_date'))->toDateString();

            $duplicate = MaintenanceEntry::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('type', 'itv')
                ->whereDate('service_date', $date)
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('service_date', 'Ya hay una ITV apuntada para ese día en este coche.');
            }

            if ($this->filled('km')) {
                $error = KmTimeline::for($vehicle)->errorFor(CarbonImmutable::parse($date), (int) $this->input('km'));

                if ($error !== null) {
                    $validator->errors()->add('km', $error);
                }
            }

            $this->checkKmConfirmation(
                $validator,
                'km',
                $vehicle,
                $this->filled('km') ? (int) $this->input('km') : null,
                $date,
            );
        }];
    }
}
