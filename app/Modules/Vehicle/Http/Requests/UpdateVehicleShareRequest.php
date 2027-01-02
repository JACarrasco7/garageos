<?php

namespace App\Modules\Vehicle\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateVehicleShareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'share_history' => ['sometimes', 'boolean'],
            'share_invoices' => ['sometimes', 'boolean'],
            'share_itv' => ['sometimes', 'boolean'],
            'share_enabled' => ['sometimes', 'boolean'],
            'share_expires_at' => ['nullable', 'date', 'after_or_equal:today'],
            'share_issues' => ['sometimes', 'boolean'],
            'share_private' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'share_expires_at.after_or_equal' => 'La fecha de caducidad no puede ser anterior a hoy.',
        ];
    }
}
