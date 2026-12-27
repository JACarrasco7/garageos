<?php

namespace App\Modules\Community\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimilarTopicsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'brand' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:80'],
            'exclude' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
