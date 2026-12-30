<?php

namespace App\Modules\Documents\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

class AnalyzeVehicleDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAiDocumentConsent() === true;
    }

    protected function failedAuthorization(): void
    {
        if ($this->user() !== null) {
            throw new AuthorizationException('Para leer documentos con IA, acepta antes el aviso de privacidad.');
        }

        parent::failedAuthorization();
    }

    public function rules(): array
    {
        return [
            'tipo' => ['nullable', 'string', 'in:ficha'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf', 'max:10240'],
            'file_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Adjunta una foto o un PDF de la ficha técnica.',
            'file.file' => 'Adjunta una foto o un PDF de la ficha técnica.',
            'file.mimes' => 'Solo vale una foto (JPG, PNG, WEBP o HEIC) o un PDF.',
            'file.max' => 'El archivo puede ocupar hasta 10 MB.',
            'file_back.mimes' => 'Solo vale una foto (JPG, PNG, WEBP o HEIC) o un PDF.',
            'file_back.max' => 'El archivo puede ocupar hasta 10 MB.',
        ];
    }
}
