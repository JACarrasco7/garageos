<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\EmailUnsubscribe;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UnsubscribeEmailController extends Controller
{
    public function show(User $user, string $type): Response
    {
        $this->ensureKnownType($type);

        return Inertia::render('Email/Unsubscribed', [
            'meta' => [
                'title' => 'Dejar de recibir correos',
                'private' => true,
            ],
            'label' => User::emailTypeLabel($type),
            'confirmUrl' => EmailUnsubscribe::confirmUrl($user, $type),
            'done' => ! $user->wantsEmail($type),
        ]);
    }

    public function confirm(User $user, string $type): RedirectResponse
    {
        $this->ensureKnownType($type);

        $user->setEmailPreference($type, false);

        return redirect()->to(EmailUnsubscribe::url($user, $type));
    }

    private function ensureKnownType(string $type): void
    {
        abort_unless(in_array($type, User::EMAIL_TYPES, true), 404);
    }
}
