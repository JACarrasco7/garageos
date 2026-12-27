<?php

namespace App\Modules\Maintenance\Http\Requests;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkshopQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workshop = Workshop::find($this->integer('workshop_id'));
        abort_if($workshop !== null && $workshop->user_id === $this->user()?->id, 403, 'No puedes pedirte presupuesto a ti mismo.');

        return true;
    }

    public function rules(): array
    {
        return [
            'workshop_id' => ['required', 'integer', Rule::exists('workshops', 'id')
                ->where(fn ($query) => $query->where('is_verified', true)->whereNotNull('user_id'))],
            'vehicle_id' => ['required', 'integer', Rule::exists('vehicles', 'id')
                ->where(fn ($query) => $query->whereIn('garage_id', $this->user()->garages()->select('id')))],
            'work_type' => ['required', Rule::in(MaintenanceEntry::TYPES)],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'share_plate' => ['sometimes', 'boolean'],
            'share_vin' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'workshop_id.required' => 'Elige un taller.',
            'workshop_id.exists' => 'Ese taller no recibe presupuestos.',
            'vehicle_id.required' => 'Elige un coche.',
            'vehicle_id.exists' => 'Ese coche no es tuyo.',
            'work_type.required' => 'Elige el trabajo que necesitas.',
            'work_type.in' => 'Elige el trabajo que necesitas.',
            'message.required' => 'Cuéntale al taller qué necesitas.',
            'message.min' => 'Cuéntale al taller un poco más.',
        ];
    }
}
