<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Services\MemberProfileService;
use App\Modules\Community\Services\UserFollowService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberProfileController extends Controller
{
    public function __construct(
        private readonly MemberProfileService $profiles,
        private readonly UserFollowService $follows,
    ) {}

    public function show(Request $request, User $user): Response
    {
        $isOwner = $request->user()->id === $user->id;

        abort_if($user->profile_hidden && ! $isOwner, 404);

        $shortName = $user->shortName();

        return Inertia::render('Profile/Show', [
            'meta' => [
                'title' => "{$shortName} · Perfil",
                'description' => "Coches del club, rutas y respuestas de {$shortName} en GarageOS.",
                'private' => true,
            ],
            'profile' => [
                'id' => $user->id,
                'name' => $shortName,
                'hidden' => (bool) $user->profile_hidden,
                'mine' => $isOwner,
                'following' => ! $isOwner && $this->follows->isFollowing($request->user(), $user),
                'followers_count' => $user->followers()->count(),
            ],
            ...$this->profiles->build($user),
        ]);
    }
}
