<?php

namespace App\Modules\Community\Http\Requests;

use App\Modules\Community\Models\ForumTopic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TopicFiltersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(array_keys(ForumTopic::CATEGORIES))],
            'brand' => ['nullable', 'string', 'max:50'],
            'solved' => ['nullable', 'boolean'],
            'unanswered' => ['nullable', 'boolean'],
            'mine' => ['nullable', 'boolean'],
            'following' => ['nullable', 'boolean'],
        ];
    }
}
