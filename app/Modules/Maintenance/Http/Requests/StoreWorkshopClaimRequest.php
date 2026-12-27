<?php

namespace App\Modules\Maintenance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWorkshopClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workshop = $this->route('workshop');
        abort_unless($workshop->is_verified, 404);

        return $workshop->isUnowned() && $this->user() !== null && $this->user()->workshop === null;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.min' => 'Cuéntanos un poco más para que podamos comprobarlo.',
        ];
    }
}
