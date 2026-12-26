<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Http\Requests\MarkSolutionRequest;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SolutionController extends Controller
{
    public function update(MarkSolutionRequest $request, ForumTopic $topic): RedirectResponse
    {
        $topic->markSolvedBy(ForumReply::findOrFail($request->validated('reply_id')));

        return back()->with('success', 'Respuesta marcada como la que lo solucionó.');
    }

    public function destroy(Request $request, ForumTopic $topic): RedirectResponse
    {
        abort_if($topic->hidden_at && ! $request->user()->can('moderate-community'), 404);
        Gate::authorize('manage-solution', $topic);

        $topic->clearSolution();

        return back()->with('success', 'Respuesta desmarcada.');
    }
}
