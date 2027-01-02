<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\SecurityLog;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * Devuelve el usuario si tiene el segundo paso activado: en ese caso NO se ha iniciado sesión
     * todavía (se pide el código en la pantalla siguiente). Devuelve null si ya ha entrado.
     *
     * @throws ValidationException
     */
    public function authenticate(): ?User
    {
        $this->ensureIsNotRateLimited();
        $credentials = $this->only('email', 'password');

        // Se comprueban las credenciales sin iniciar sesión: si la cuenta tiene segundo paso no se
        // toca el remember_token ni se cierran otras sesiones ni se dispara el evento de entrada.
        if (! Auth::validate($credentials)) {
            RateLimiter::hit($this->throttleKey());

            SecurityLog::record(SecurityLog::LOGIN_FAILED, $this->userId());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        $user = User::where('email', $this->string('email'))->first();

        if ($user !== null && $user->hasTwoFactor()) {
            return $user;
        }

        Auth::attempt($credentials, $this->boolean('remember'));

        return null;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        SecurityLog::record(SecurityLog::LOGIN_LOCKED, $this->userId());

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }

    private function userId(): ?int
    {
        return User::where('email', $this->string('email'))->value('id');
    }
}
