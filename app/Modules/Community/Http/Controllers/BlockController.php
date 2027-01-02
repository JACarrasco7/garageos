<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Services\BlockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    public function __construct(private readonly BlockService $blocks) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403);

        $this->blocks->block($request->user(), $user);

        return redirect()->route('profile.edit')->with('success', 'Has bloqueado a '.$user->shortName().'.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403);

        $this->blocks->unblock($request->user(), $user);

        return back()->with('success', 'Ya no tienes bloqueado a '.$user->shortName().'.');
    }
}
