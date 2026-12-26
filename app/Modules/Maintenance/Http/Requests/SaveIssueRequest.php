<?php

namespace App\Modules\Maintenance\Http\Requests;

use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveIssueRequest extends FormRequest
{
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
        ];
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
