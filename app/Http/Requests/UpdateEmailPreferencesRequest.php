<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmailPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return collect(User::EMAIL_TYPES)
            ->mapWithKeys(fn (string $type) => [$type => ['required', 'boolean']])
            ->all();
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Indica qué correos quieres recibir.',
            '*.boolean' => 'Indica qué correos quieres recibir.',
        ];
    }
}
