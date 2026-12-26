<?php

namespace App\Modules\Community\Http\Requests;

use App\Modules\Community\Models\ForumTopic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkSolutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $topic = $this->route('topic');

        if (! $topic instanceof ForumTopic || $this->user() === null) {
            return false;
        }

        if ($topic->hidden_at && ! $this->user()->can('moderate-community')) {
            abort(404);
        }

        return $this->user()->can('manage-solution', $topic);
    }

    public function rules(): array
    {
        $topic = $this->route('topic');

        return [
            'reply_id' => [
                'required',
                'integer',
                Rule::exists('forum_replies', 'id')
                    ->where(fn ($query) => $query->where('topic_id', $topic->id)->whereNull('hidden_at')),
            ],
        ];
    }
}
