<?php

namespace App\Modules\Community\Http\Requests;

use App\Modules\Community\Services\CommunitySearchService;
use Illuminate\Foundation\Http\FormRequest;

class CommunitySearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:'.CommunitySearchService::MAX_LENGTH],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max' => 'La búsqueda no puede tener más de '.CommunitySearchService::MAX_LENGTH.' caracteres.',
        ];
    }
}
