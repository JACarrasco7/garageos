<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    private const VERIFY_LINK_MINUTES = 60;

    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return Inertia::render('Auth/VerifyEmail', [
            'status' => session('status'),
            'localVerifyUrl' => $this->localVerifyUrl($request),
        ]);
    }

    /**
     * Atajo solo para pruebas locales: con el correo en el log nadie puede abrir el enlace.
     */
    private function localVerifyUrl(Request $request): ?string
    {
        if (! app()->isLocal() || config('mail.default') !== 'log') {
            return null;
        }

        $user = $request->user();

        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(self::VERIFY_LINK_MINUTES),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );
    }
}
