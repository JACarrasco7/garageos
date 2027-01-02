<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Services\TwoFactorService;
use App\Modules\Identity\Support\Totp;
use App\Modules\Identity\Support\TwoFactorQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        $pending = ! $user->hasTwoFactor() && filled($user->two_factor_secret);

        return Inertia::render('Profile/TwoFactor', [
            'enabled' => $user->hasTwoFactor(),
            'recommended' => $user->isSuperAdmin() || $user->can('moderate-community'),
            'pending' => $pending,
            'secret' => $pending ? $user->two_factor_secret : null,
            'qr' => $pending
                ? TwoFactorQr::dataUri(Totp::provisioningUri('GarageOS', $user->email, (string) $user->two_factor_secret))
                : null,
            'recoveryCodes' => session('recoveryCodes'),
        ]);
    }

    /** Pide contraseña y abre la activación: clave y QR para la app de autenticación. */
    public function begin(Request $request, TwoFactorService $service): RedirectResponse
    {
        $this->confirmPassword($request);

        if (! $request->user()->hasTwoFactor()) {
            $service->begin($request->user());
        }

        return redirect()->route('two-factor.show');
    }

    /** Confirma con el primer código y enseña los códigos de recuperación (una sola vez). */
    public function confirm(Request $request, TwoFactorService $service): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);

        $codes = $service->confirm($request->user(), $data['code']);

        if ($codes === null) {
            throw ValidationException::withMessages([
                'code' => 'El código no es válido. Mira que la hora del móvil esté bien y prueba con el código de ahora.',
            ]);
        }

        return redirect()->route('two-factor.show')
            ->with('success', 'Segundo paso activado. Guarda los códigos de recuperación en un sitio seguro: no se vuelven a enseñar.')
            ->with('recoveryCodes', $codes);
    }

    /** Quita el segundo paso después de pedir la contraseña. */
    public function destroy(Request $request, TwoFactorService $service): RedirectResponse
    {
        $this->confirmPassword($request);

        $service->disable($request->user());

        return redirect()->route('two-factor.show')->with('success', 'Segundo paso desactivado.');
    }

    /** Deja a medias la activación sin activar nada. */
    public function cancel(Request $request): RedirectResponse
    {
        if (! $request->user()->hasTwoFactor()) {
            $request->user()->forceFill(['two_factor_secret' => null])->save();
        }

        return redirect()->route('two-factor.show');
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->string('password'), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'La contraseña no es correcta.']);
        }
    }
}
