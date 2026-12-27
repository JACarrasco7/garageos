<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumReplyHelpfulVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HelpfulVoteController extends Controller
{
    public function store(Request $request, ForumReply $reply): RedirectResponse
    {
        $this->guardVotable($request, $reply);

        ForumReplyHelpfulVote::firstOrCreate([
            'reply_id' => $reply->id,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Respuesta marcada como útil.');
    }

    public function destroy(Request $request, ForumReply $reply): RedirectResponse
    {
        $this->guardVotable($request, $reply);

        ForumReplyHelpfulVote::where('reply_id', $reply->id)
            ->where('user_id', $request->user()->id)
            ->delete();

        return back()->with('success', 'Voto quitado.');
    }

    private function guardVotable(Request $request, ForumReply $reply): void
    {
        $reply->loadMissing('topic');

        abort_if($reply->hidden_at !== null || $reply->topic->hidden_at !== null, 404);
        abort_if($reply->user_id === $request->user()->id, 403);
    }
}
