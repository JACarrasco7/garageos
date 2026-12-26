<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Services\ForumFollowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    public function __construct(private readonly ForumFollowService $follows) {}

    public function store(Request $request, ForumTopic $topic): RedirectResponse
    {
        abort_if($topic->hidden_at, 404);

        $this->follows->follow($topic, $request->user()->id);

        return back()->with('success', 'Sigues este tema.');
    }

    public function destroy(Request $request, ForumTopic $topic): RedirectResponse
    {
        abort_if($topic->hidden_at, 404);

        $this->follows->unfollow($topic, $request->user()->id);

        return back()->with('success', 'Dejas de seguir este tema.');
    }
}
