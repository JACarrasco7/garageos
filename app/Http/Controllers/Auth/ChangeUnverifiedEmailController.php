<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangeUnverifiedEmailRequest;
use Illuminate\Http\RedirectResponse;

class ChangeUnverifiedEmailController extends Controller
{
    /**
     * Corrige el correo de una cuenta aún sin verificar y reenvía el enlace al nuevo.
     */
    public function __invoke(ChangeUnverifiedEmailRequest $request): RedirectResponse
    {
        $user = $request->user();
        $email = $request->validated('email');

        if ($user->email !== $email) {
            $user->forceFill([
                'email' => $email,
                'email_verified_at' => null,
            ])->save();

            $user->sendEmailVerificationNotification();
        }

        return back()->with('status', 'verification-email-changed');
    }
}
