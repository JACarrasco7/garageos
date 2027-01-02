<?php

namespace App\Modules\Maintenance\Http\Requests;

use App\Modules\Vehicle\Http\Requests\Concerns\ChecksKmConfirmation;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class SaveIssueRequest extends FormRequest
{
    use ChecksKmConfirmation;

    public function authorize(): bool
    {
        /** @var Vehicle $vehicle */
        $vehicle = $this->route('vehicle');

        return Gate::allows('update', $vehicle);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'reported_date' => ['required', 'date', 'before_or_equal:today'],
            'km' => ['required', 'integer', 'min:0', 'max:9999999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'confirmar_km' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $vehicle = $this->route('vehicle');
            $km = $this->filled('km') ? $this->integer('km') : null;
            $date = $this->filled('reported_date') ? (string) $this->input('reported_date') : null;

            $this->checkKmConfirmation($validator, 'km', $vehicle, $km, $date);
        }];
    }

    public function messages(): array
    {
        return [
            'reported_date.before_or_equal' => 'La fecha no puede ser futura.',
            'photo.max' => 'La foto puede ocupar hasta 20 MB.',
            'photo.image' => 'Eso no es una foto.',
        ];
    }
}
