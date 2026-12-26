<?php

namespace App\Modules\Maintenance\Http\Requests;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveWorkshopReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workshop = $this->route('workshop');

        abort_if($workshop->user_id === $this->user()?->id, 403);
        abort_unless($workshop->is_verified, 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
            'work_type' => ['nullable', Rule::in(MaintenanceEntry::TYPES)],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')
                ->where(fn ($query) => $query->whereIn('garage_id', $this->user()->garages()->select('id')))],
            'cost' => ['nullable', 'numeric', 'gt:0', 'max:99999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.exists' => 'Ese coche no es tuyo.',
            'cost.gt' => 'El coste tiene que ser mayor que cero.',
        ];
    }
}
