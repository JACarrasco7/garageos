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
 */
class TwoFactorChallengeController extends Controller
{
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

        $remember = (bool) $request->session()->pull('two_factor_remember', false);
        $request->session()->forget('two_factor_pending_user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /** Cancela el intento y vuelve a la pantalla de entrar. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget(['two_factor_pending_user_id', 'two_factor_remember']);

        return redirect()->route('login');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('two_factor_pending_user_id');

        return $id === null ? null : User::find($id);
    }
}
