<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Http\Requests\Concerns\ChecksKmConfirmation;
use App\Modules\Vehicle\Support\KmTimeline;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class StoreKmRequest extends FormRequest
{
    use ChecksKmConfirmation;

    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'km' => ['required', 'integer', 'min:1', 'max:9999999'],
            'recorded_at' => ['required', 'date', 'before_or_equal:today'],
            'confirmar_km' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $vehicle = $this->route('vehicle');
            $timeline = KmTimeline::for($vehicle);
            $error = $timeline->higherReadingAfterErrorFor($this->date('recorded_at'), $this->integer('km'));

            if ($error !== null) {
                $validator->errors()->add('km', $error);

                return;
            }

            $this->checkKmConfirmation(
                $validator,
                'km',
                $vehicle,
                $this->integer('km'),
                $this->date('recorded_at')?->toDateString(),
                true,
            );
        }];
    }

    public function messages(): array
    {
        return [
            'recorded_at.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}
