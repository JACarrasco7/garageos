<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Services\ForumFollowService;
use App\Modules\Community\Services\ForumReplyNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReplyController extends Controller
{
    public function __construct(
        private readonly ForumFollowService $follows,
        private readonly ForumReplyNotifier $notifier,
    ) {}

    public function store(Request $request, ForumTopic $topic): RedirectResponse
    {
        abort_if($topic->hidden_at, 404);

        if ($topic->locked_at) {
            return back()->with('error', 'Este tema está cerrado.');
        }

        $viewer = $request->user();

        if ($viewer->isSuspended()) {
            return back()->with('error', User::SUSPENDED_ACTION_ERROR);
        }

        if ($topic->user_id !== null && $viewer->isBlockedWith(User::findOrFail($topic->user_id))) {
            return back()->with('error', 'No puedes responder en este tema.');
        }

        $data = $request->validate([...$this->rules(), ...ForumReply::PHOTO_RULES]);

        $reply = DB::transaction(function () use ($topic, $data, $request) {
            $reply = $topic->replies()->create(['body' => $data['body'], 'user_id' => $request->user()->id]);
            $reply->addPhotos($data['photos'] ?? []);

            return $reply;
        });
        $topic->refreshActivity();
        $this->follows->ensureFollowing($topic, $request->user()->id);
        $this->notifier->notifyFollowers($topic, $request->user());

        $lastPage = (int) ceil(max(1, $topic->replies_count) / 50);

        return redirect()->route('community.show', ['topic' => $topic, ...($lastPage > 1 ? ['page' => $lastPage] : [])])
            ->with('success', 'Respuesta publicada.');
    }

    public function update(Request $request, ForumReply $reply): RedirectResponse
    {
        Gate::authorize('update-content', $reply);

        $reply->update($request->validate($this->rules()));

        return back()->with('success', 'Respuesta guardada.');
    }

    public function destroy(ForumReply $reply): RedirectResponse
    {
        Gate::authorize('update-content', $reply);

        $reply->delete();
        $reply->topic->refreshActivity();

        return back()->with('success', 'Respuesta borrada.');
    }

    public function destroyPhoto(Request $request, ForumPhoto $photo): RedirectResponse
    {
        $photoable = $photo->photoable;
        abort_if($photoable === null, 404);

        $ownUpload = $photo->user_id !== null && $photo->user_id === $request->user()->id;

        if (! $ownUpload) {
            Gate::authorize('update-content', $photoable);
        }

        $photo->delete();

        return back()->with('success', 'Foto borrada.');
    }

    private function rules(): array
    {
        return ['body' => ['required', 'string', 'min:2', 'max:10000']];
    }
}
