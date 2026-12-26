<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReplyController extends Controller
{
    public function store(Request $request, ForumTopic $topic): RedirectResponse
    {
        abort_if($topic->hidden_at, 404);

        if ($topic->locked_at) {
            return back()->with('error', 'Este tema está cerrado.');
        }

        $data = $request->validate([...$this->rules(), ...ForumReply::PHOTO_RULES]);

        DB::transaction(fn () => $topic->replies()
            ->create(['body' => $data['body'], 'user_id' => $request->user()->id])
            ->addPhotos($data['photos'] ?? []));
        $topic->refreshActivity();

        if ($topic->user_id && $topic->user_id !== $request->user()->id) {
            Notification::create([
                'user_id' => $topic->user_id,
                'type' => 'comunidad',
                'title' => "{$request->user()->name} ha respondido a tu tema",
                'body' => $topic->title,
                'channel' => 'in_app',
                'data' => ['url' => route('community.show', $topic, false)],
            ]);
        }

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

    public function destroyPhoto(ForumPhoto $photo): RedirectResponse
    {
        Gate::authorize('update-content', $photo->photoable);

        $photo->delete();

        return back()->with('success', 'Foto borrada.');
    }

    private function rules(): array
    {
        return ['body' => ['required', 'string', 'min:2', 'max:10000']];
    }
}
