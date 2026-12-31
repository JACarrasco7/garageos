<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\MailDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
            'mailFailed' => session('status') === MailDelivery::FAILURE_MESSAGE,
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $status = null;
        $sent = MailDelivery::attempt(function () use ($request, &$status) {
            $status = Password::sendResetLink($request->only('email'));
        });

        if (! $sent) {
            return back()->with('status', MailDelivery::FAILURE_MESSAGE);
        }

        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            return back()->with('status', __('passwords.sent'));
        }

        throw ValidationException::withMessages([
            'email' => [trans($status)],
        ]);
    }
}
