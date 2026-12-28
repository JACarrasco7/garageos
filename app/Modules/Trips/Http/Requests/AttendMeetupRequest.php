<?php

namespace App\Modules\Trips\Http\Requests;

use App\Modules\Community\Models\ClubCar;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class AttendMeetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'club_car_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null) {
                        return;
                    }

                    $isOwnPublishedCar = is_scalar($value)
                        && ctype_digit((string) $value)
                        && ClubCar::ownedBy($this->user()->id)->whereKey((int) $value)->exists();

                    if (! $isOwnPublishedCar) {
                        $fail('Elige un coche tuyo que esté publicado en el club.');
                    }
                },
            ],
        ];
    }
}
