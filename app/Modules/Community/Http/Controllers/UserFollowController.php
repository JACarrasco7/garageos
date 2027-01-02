<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Services\UserFollowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserFollowController extends Controller
{
    public function __construct(private readonly UserFollowService $follows) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $this->follows->follow($request->user(), $user);

        return back()->with('success', "Sigues a {$user->shortName()}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);

        $this->follows->unfollow($request->user(), $user);

        return back()->with('success', "Ya no sigues a {$user->shortName()}.");
    }

    private function guard(Request $request, User $user): void
    {
        abort_if($request->user()->is($user), 403);
        abort_if($user->profile_hidden, 404);
        abort_if($request->user()->isBlockedWith($user), 404);
    }
}
