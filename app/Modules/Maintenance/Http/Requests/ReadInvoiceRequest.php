<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReadInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle');

        return $vehicle !== null
            && Gate::allows('update', $vehicle->garage)
            && $this->user()?->hasAiInvoiceConsent() === true;
    }

    protected function failedAuthorization(): void
    {
        $vehicle = $this->route('vehicle');

        if ($vehicle !== null && Gate::allows('update', $vehicle->garage)) {
            throw new AuthorizationException('Para leer la factura con IA, acepta antes el permiso.');
        }

        parent::failedAuthorization();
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
