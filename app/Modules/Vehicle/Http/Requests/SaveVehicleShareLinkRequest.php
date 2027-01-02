<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveVehicleShareLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'],
            'preset' => ['nullable', 'string', Rule::in(array_keys(SharePermissions::LINK_PRESETS))],
            'permissions' => ['nullable', 'array'],
            'permissions.history' => ['sometimes', 'boolean'],
            'permissions.photos' => ['sometimes', 'boolean'],
            'permissions.invoices' => ['sometimes', 'boolean'],
            'permissions.documents' => ['sometimes', 'boolean'],
            'permissions.expenses' => ['sometimes', 'boolean'],
            'permissions.private' => ['sometimes', 'boolean'],
            'permissions.issues' => ['sometimes', 'boolean'],
            'permissions.alerts' => ['sometimes', 'boolean'],
            'permissions.km' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'expires_at.after_or_equal' => 'La fecha de caducidad no puede ser anterior a hoy.',
        ];
    }
}
