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

            $bounds = KmTimeline::for($this->route('vehicle'))->boundsAt($this->date('recorded_at'));
            $km = $this->integer('km');
            $format = fn (int $value) => number_format($value, 0, ',', '.');

            if ($bounds['min'] !== null && $km < $bounds['min']) {
                $validator->errors()->add('km', "Antes de esa fecha ya tenía {$format($bounds['min'])} km.");
            }

            if ($bounds['max'] !== null && $km > $bounds['max']) {
                $validator->errors()->add('km', "Después de esa fecha tenía {$format($bounds['max'])} km.");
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
