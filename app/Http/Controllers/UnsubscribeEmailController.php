<?php

namespace App\Http\Controllers;

use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class UnsubscribeEmailController extends Controller
{
    public function __invoke(User $user, string $type): Response
    {
        abort_unless(in_array($type, User::EMAIL_TYPES, true), 404);

        $user->setEmailPreference($type, false);

        return Inertia::render('Email/Unsubscribed', [
            'meta' => [
                'title' => 'Correos dados de baja',
                'private' => true,
            ],
            'label' => User::emailTypeLabel($type),
        ]);
    }
}
