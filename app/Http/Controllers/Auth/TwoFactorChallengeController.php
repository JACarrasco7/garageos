<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Services\TwoFactorService;
use App\Support\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * La pantalla que sale después de la contraseña cuando el usuario tiene el segundo paso activado.
 * La espera dura 10 minutos y se invalida si la contraseña de la cuenta cambia.
 */
class TwoFactorChallengeController extends Controller
{
    public const PENDING_USER = 'two_factor_pending_user_id';

    public const PENDING_REMEMBER = 'two_factor_pending_remember';

    public const PENDING_EXPIRES = 'two_factor_pending_expires_at';

    public const PENDING_PASSWORD = 'two_factor_pending_password';

    public const PENDING_MINUTES = 10;

    /** Guarda en la sesión que este usuario ha pasado la contraseña y espera el código. */
    public static function remember(Request $request, User $user, bool $remember): void
    {
        $request->session()->put([
            self::PENDING_USER => $user->id,
            self::PENDING_REMEMBER => $remember,
            self::PENDING_EXPIRES => now()->addMinutes(self::PENDING_MINUTES)->timestamp,
            self::PENDING_PASSWORD => hash('sha256', (string) $user->password),
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        if ($this->pendingUser($request) === null) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(Request $request, TwoFactorService $service): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $request->validate(['code' => ['required', 'string', 'max:20']]);

        if ($service->locked($user)) {
            $seconds = $service->lockWaitSeconds($user);

            throw ValidationException::withMessages([
                'code' => "Demasiados intentos. Vuelve a probar en {$seconds} segundos.",
            ]);
        }

        if (! $service->verify($user, (string) $request->string('code'))) {
            $service->hit($user);
            SecurityLog::record(SecurityLog::LOGIN_FAILED, $user->id);

            throw ValidationException::withMessages(['code' => 'El código no es válido.']);
        }

        $remember = (bool) $request->session()->pull(self::PENDING_REMEMBER, false);
        $request->session()->forget([
            self::PENDING_USER, self::PENDING_REMEMBER, self::PENDING_EXPIRES, self::PENDING_PASSWORD,
        ]);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /** Cancela el intento y vuelve a la pantalla de entrar. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget([
            self::PENDING_USER, self::PENDING_REMEMBER, self::PENDING_EXPIRES, self::PENDING_PASSWORD,
        ]);

        return redirect()->route('login');
    }

    private function pendingUser(Request $request): ?User
    {
        $session = $request->session();
        $id = $session->get(self::PENDING_USER);
        $expires = (int) $session->get(self::PENDING_EXPIRES, 0);
        $fingerprint = (string) $session->get(self::PENDING_PASSWORD, '');

        if ($id === null || $expires <= now()->timestamp) {
            $session->forget([self::PENDING_USER, self::PENDING_REMEMBER, self::PENDING_EXPIRES, self::PENDING_PASSWORD]);

            return null;
        }

        $user = User::find($id);

        // Si la contraseña ha cambiado desde que se escribió, la espera ya no vale.
        if ($user === null || ! hash_equals($fingerprint, hash('sha256', (string) $user->password))) {
            $session->forget([self::PENDING_USER, self::PENDING_REMEMBER, self::PENDING_EXPIRES, self::PENDING_PASSWORD]);

            return null;
        }

        return $user;
    }
}
