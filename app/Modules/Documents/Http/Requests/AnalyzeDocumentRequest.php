<?php

namespace App\Modules\Documents\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AnalyzeDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle');

        return $vehicle !== null
            && Gate::allows('update', $vehicle->garage)
            && $this->user()?->hasAiDocumentConsent() === true;
    }

    protected function failedAuthorization(): void
    {
        $vehicle = $this->route('vehicle');

        if ($vehicle !== null && Gate::allows('update', $vehicle->garage)) {
            throw new AuthorizationException('Para leer documentos con IA, acepta antes el aviso de privacidad.');
        }

        parent::failedAuthorization();
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', 'string', 'in:ficha,factura,itv'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf', 'max:10240'],
            'file_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Indica qué tipo de documento es.',
            'tipo.in' => 'El tipo tiene que ser ficha, factura o itv.',
            'file.required' => 'Adjunta una foto o un PDF del documento.',
            'file.file' => 'Adjunta una foto o un PDF del documento.',
            'file.mimes' => 'Solo vale una foto (JPG, PNG, WEBP o HEIC) o un PDF.',
            'file.max' => 'El archivo puede ocupar hasta 10 MB.',
            'file_back.mimes' => 'Solo vale una foto (JPG, PNG, WEBP o HEIC) o un PDF.',
            'file_back.max' => 'El archivo puede ocupar hasta 10 MB.',
        ];
    }
}
