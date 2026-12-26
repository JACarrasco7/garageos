<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ManageWorkshopReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workshop = $this->route('workshop');
        $review = $this->route('review');

        abort_unless($review->workshop_id === $workshop->id, 404);

        return $workshop->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        if ($this->isMethod('delete')) {
            return [];
        }

        return [
            'reply' => ['required', 'string', 'max:500'],
        ];
    }
}
