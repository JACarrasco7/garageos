<?php

namespace App\Modules\VehicleImport\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('import') || $this->user()->can('update', $this->route('import'));
    }

    public function rules(): array
    {
        return [
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'link' => ['nullable', 'url:http,https', 'max:255'],
            'vin' => ['nullable', 'string', 'size:17'],
            'plate_original' => ['nullable', 'string', 'max:20'],
            'purchase_date' => ['nullable', 'date'],
            'arrival_date' => ['nullable', 'date', 'after_or_equal:purchase_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'vin.size' => 'El bastidor tiene 17 caracteres.',
            'arrival_date.after_or_equal' => 'No puede llegar antes de comprarlo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'link' => 'enlace',
            'vin' => 'bastidor',
            'plate_original' => 'matrícula de origen',
            'purchase_date' => 'fecha de compra',
            'arrival_date' => 'fecha de llegada',
        ];
    }
}
