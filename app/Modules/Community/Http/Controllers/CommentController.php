<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Http\Requests\StoreCommentRequest;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Services\CommentNotifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function __construct(private readonly CommentNotifier $notifier) {}

    public function store(StoreCommentRequest $request, string $type, int $id): RedirectResponse
    {
        $viewer = $request->user();
        $commentable = $this->target($type, $id);

        if ($viewer->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        if ($commentable->hasBlockedCommenter($viewer)) {
            return back()->with('error', 'No puedes comentar en esta publicación.');
        }

        $commentable->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $this->notifier->notifyOwner($commentable, $request->user());

        return back()->with('success', 'Comentario publicado.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete-comment', $comment);

        $comment->delete();

        return back()->with('success', 'Comentario borrado.');
    }

    private function target(string $type, int $id): Model
    {
        $class = Comment::TARGETS[$type] ?? abort(404);

        return $class::visible()->findOrFail($id);
    }
}
