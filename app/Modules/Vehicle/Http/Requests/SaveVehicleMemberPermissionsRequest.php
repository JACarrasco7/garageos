<?php

namespace App\Modules\Vehicle\Http\Requests;

use App\Modules\Vehicle\Support\SharePermissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveVehicleMemberPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('vehicle')->garage);
    }

    public function rules(): array
    {
        return [
            'email' => ['nullable', 'email', 'max:255'],
            'preset' => ['nullable', 'string', Rule::in(array_keys(SharePermissions::MEMBER_PRESETS))],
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
            'permissions.add_maintenance' => ['sometimes', 'boolean'],
            'permissions.update_km' => ['sometimes', 'boolean'],
            'permissions.add_issues' => ['sometimes', 'boolean'],
        ];
    }
}
