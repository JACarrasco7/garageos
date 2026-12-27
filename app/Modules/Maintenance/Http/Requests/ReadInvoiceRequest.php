<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReadInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle');

        return $vehicle !== null && Gate::allows('update', $vehicle->garage);
    }

    public function rules(): array
    {
        return [
            'invoice' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'invoice.required' => 'Adjunta una foto de la factura.',
            'invoice.file' => 'Adjunta una foto de la factura.',
            'invoice.mimes' => 'Solo vale una foto de la factura (jpg, png o webp). El PDF no se puede leer todavía.',
            'invoice.max' => 'La foto puede ocupar hasta 10 MB.',
        ];
    }
}
