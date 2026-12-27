<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RespondWorkshopQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('quote')->workshop->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'response_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Pon el importe.',
            'amount.gt' => 'El importe tiene que ser mayor que cero.',
            'response_note.max' => 'La nota no puede pasar de 1000 letras.',
        ];
    }
}
