<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateAlertPreferencesRequest;
use App\Http\Requests\UpdateEmailPreferencesRequest;
use App\Http\Requests\UpdateMessagePolicyRequest;
use App\Http\Requests\UpdateProfileVisibilityRequest;
use App\Mail\EmailChangedMail;
use App\Models\User;
use App\Support\MailDelivery;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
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
            'messagePolicy' => $request->user()->message_policy ?? 'all',
            'blockedUsers' => $request->user()->blocksMade()
                ->with('blocked:id,name')
                ->latest('id')
                ->get()
                ->filter(fn ($block) => $block->blocked !== null)
                ->map(fn ($block) => [
                    'id' => $block->blocked->id,
                    'name' => $block->blocked->shortName(),
                ])
                ->values(),
            'alertInApp' => (bool) ($request->user()->alert_in_app ?? true),
            'alertByEmail' => (bool) ($request->user()->alert_by_email ?? true),
            'emailPreferences' => $request->user()->emailPreferences(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldEmail = $user->email;

        $user->fill($request->safe()->only(['name', 'email']));

        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $verificationSent = MailDelivery::attempt(fn () => $user->sendEmailVerificationNotification(), 'Verificación de correo');
            $noticeSent = MailDelivery::attempt(fn () => Mail::to($oldEmail)->send(new EmailChangedMail($user->email)), EmailChangedMail::class);

            if (! $verificationSent || ! $noticeSent) {
                return Redirect::route('profile.edit')->with('error', MailDelivery::FAILURE_MESSAGE);
            }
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

    public function updateEmailPreferences(UpdateEmailPreferencesRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $preferences = collect(User::EMAIL_TYPES)
            ->mapWithKeys(fn (string $type) => [$type => (bool) $data[$type]])
            ->all();

        $request->user()->forceFill(['email_preferences' => $preferences])->save();

        return back()->with('success', 'Preferencias de correo guardadas.');
    }

    public function updateVisibility(UpdateProfileVisibilityRequest $request): RedirectResponse
    {
        $hidden = $request->boolean('hidden');
        $request->user()->forceFill(['profile_hidden' => $hidden])->save();

        return back()->with('success', $hidden ? 'Tu perfil ya no lo ven los demás.' : 'Tu perfil ya es visible para la comunidad.');
    }

    public function updateMessagePolicy(UpdateMessagePolicyRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['message_policy' => $request->validated('policy')])->save();

        return back()->with('success', 'Preferencia de mensajes guardada.');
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
