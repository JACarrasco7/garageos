<?php

namespace App\Modules\Documents\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('vehicle')->garage);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:ficha,factura,itv,permiso,seguro,impuesto,otro'],
            'title' => ['nullable', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,heic,heif', 'max:10240'],
            'km_at_time' => ['nullable', 'integer', 'min:0'],
            'document_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', Rule::when($this->filled('document_date'), 'after_or_equal:document_date')],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'parsed_data' => ['nullable', 'array'],
        ];
    }
}
