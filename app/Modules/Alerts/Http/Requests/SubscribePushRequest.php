<?php

namespace App\Modules\Alerts\Http\Requests;

use App\Modules\Alerts\Support\PushEndpoint;
use Illuminate\Foundation\Http\FormRequest;

class SubscribePushRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'url', 'max:500', function (string $attribute, mixed $value, \Closure $fail) {
                if (! PushEndpoint::isAllowed((string) $value)) {
                    $fail('La dirección del dispositivo no es un servicio de avisos conocido.');
                }
            }],
            'content_encoding' => ['nullable', 'string', 'in:aes128gcm'],
            'keys' => ['nullable', 'array'],
            'keys.p256dh' => ['nullable', 'string', 'max:255'],
            'keys.auth' => ['nullable', 'string', 'max:255'],
        ];
    }
}
