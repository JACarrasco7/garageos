<?php

namespace App\Modules\Marketplace\Http\Requests;

use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Vehicle\Models\Vehicle;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        return $listing === null || Gate::allows('update', $listing);
    }

    public function rules(): array
    {
        $creating = $this->route('listing') === null;

        return [
            'vehicle_id' => [Rule::requiredIf($creating), Rule::excludeIf(! $creating), 'integer', $this->ownVehicleNotListed(...)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'is_negotiable' => ['required', 'boolean'],
            'location_city' => ['required', 'string', 'max:100'],
            'location_region' => ['required', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(MarketplaceListing::OWNER_STATUSES)],
        ];
    }

    public function attributes(): array
    {
        return [
            'vehicle_id' => 'el coche',
            'location_city' => 'la ciudad',
            'location_region' => 'la provincia',
        ];
    }

    private function ownVehicleNotListed(string $attribute, mixed $value, Closure $fail): void
    {
        $vehicle = Vehicle::with('garage')->find($value);

        if ($vehicle?->garage->user_id !== $this->user()->id) {
            $fail('Ese coche no es tuyo.');
        } elseif (MarketplaceListing::where('vehicle_id', $value)->active()->exists()) {
            $fail('Ese coche ya tiene un anuncio activo.');
        }
    }
}
