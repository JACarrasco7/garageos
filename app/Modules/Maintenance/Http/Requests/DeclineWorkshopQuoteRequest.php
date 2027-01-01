<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeclineWorkshopQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('quote')->workshop->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'decline_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'decline_reason.max' => 'El motivo no puede pasar de 1000 letras.',
        ];
    }
}
