<?php

namespace App\Modules\Community\Http\Requests;

use App\Modules\Community\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'min:2', 'max:'.Comment::MAX_LENGTH]];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Escribe un comentario.',
            'body.max' => 'El comentario no puede tener más de '.Comment::MAX_LENGTH.' caracteres.',
        ];
    }
}
