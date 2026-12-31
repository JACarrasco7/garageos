<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Support\KmTimeline;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class StoreKmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'km' => ['required', 'integer', 'min:1', 'max:9999999'],
            'recorded_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $error = KmTimeline::for($this->route('vehicle'))->errorFor($this->date('recorded_at'), $this->integer('km'));

            if ($error !== null) {
                $validator->errors()->add('km', $error);
            }
        }];
    }

    public function messages(): array
    {
        return [
            'recorded_at.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}
