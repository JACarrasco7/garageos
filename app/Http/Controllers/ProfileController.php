<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateAlertPreferencesRequest;
use App\Http\Requests\UpdateProfileVisibilityRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'profileHidden' => (bool) $request->user()->profile_hidden,
            'alertInApp' => (bool) ($request->user()->alert_in_app ?? true),
            'alertByEmail' => (bool) ($request->user()->alert_by_email ?? true),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        $emailChanged = $request->user()->isDirty('email');

        if ($emailChanged) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if ($emailChanged) {
            $request->user()->sendEmailVerificationNotification();
        }

        return Redirect::route('profile.edit');
    }

    public function updateAlertPreferences(UpdateAlertPreferencesRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $request->user()->forceFill([
            'alert_in_app' => (bool) $data['in_app'],
            'alert_by_email' => (bool) $data['email'],
        ])->save();

        return back()->with('success', 'Preferencias de avisos guardadas.');
    }

    public function updateVisibility(UpdateProfileVisibilityRequest $request): RedirectResponse
    {
        $hidden = $request->boolean('hidden');
        $request->user()->forceFill(['profile_hidden' => $hidden])->save();

        return back()->with('success', $hidden ? 'Tu perfil ya no lo ven los demás.' : 'Tu perfil ya es visible para la comunidad.');
    }

    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update([
            'fcm_token' => $request->fcm_token,
        ]);

        return response()->json(['success' => true]);
    }
}
