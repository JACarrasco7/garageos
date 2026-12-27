<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkshopProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('workshop')->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'opening_hours' => ['nullable', 'string', 'max:500'],
            'brands' => ['nullable', 'string', 'max:500'],
            'services' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'website.url' => 'Escribe una dirección web que empiece por http:// o https://.',
        ];
    }
}
