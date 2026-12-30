<?php

namespace App\Modules\Documents\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreReviewedDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle');

        return $vehicle !== null && Gate::allows('update', $vehicle->garage);
    }

    protected function prepareForValidation(): void
    {
        $data = $this->input('datos');

        if (is_string($data)) {
            $decoded = json_decode($data, true);

            if (is_array($decoded)) {
                $this->merge(['datos' => $decoded]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', 'string', 'in:ficha,factura,itv'],
            'datos' => ['required', 'array'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf', 'max:10240'],
            'apply_to_vehicle' => ['nullable', 'boolean'],
            'title' => ['nullable', 'string', 'max:150'],
            'confirmar' => ['nullable', 'array'],
            'confirmar.*' => ['string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.in' => 'El tipo tiene que ser ficha, factura o itv.',
            'file.required' => 'Falta el archivo original del documento.',
            'file.mimes' => 'Solo vale una foto (JPG, PNG, WEBP o HEIC) o un PDF.',
            'file.max' => 'El archivo puede ocupar hasta 10 MB.',
            'datos.required' => 'Faltan los datos revisados del documento.',
            'datos.array' => 'Los datos revisados no son válidos.',
        ];
    }
}
