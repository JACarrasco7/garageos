<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Services\MemberProfileService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberProfileController extends Controller
{
    public function __construct(private readonly MemberProfileService $profiles) {}

    public function show(Request $request, User $user): Response
    {
        $isOwner = $request->user()->id === $user->id;

        abort_if($user->profile_hidden && ! $isOwner, 404);

        return Inertia::render('Profile/Show', [
            'meta' => [
                'title' => "{$user->name} · Perfil",
                'description' => "Coches del club, rutas y respuestas de {$user->name} en GarageOS.",
                'private' => true,
            ],
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'hidden' => (bool) $user->profile_hidden,
                'mine' => $isOwner,
            ],
            ...$this->profiles->build($user),
        ]);
    }
}
