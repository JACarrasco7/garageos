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
            'valid_until' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Pon el importe.',
            'amount.gt' => 'El importe tiene que ser mayor que cero.',
            'response_note.max' => 'La nota no puede pasar de 1000 letras.',
            'valid_until.date' => 'Pon una fecha de validez válida.',
            'valid_until.after_or_equal' => 'La validez tiene que ser hoy o más adelante.',
        ];
    }
}
