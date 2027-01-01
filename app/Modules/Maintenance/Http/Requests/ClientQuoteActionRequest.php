<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Anular, aceptar o rechazar un presupuesto: solo su dueño.
 */
class ClientQuoteActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('quote')->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        return [];
    }
}
