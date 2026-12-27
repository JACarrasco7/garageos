<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\Comment;
use Illuminate\Database\Eloquent\Model;

class CommentService
{
    private const PER_PAGE = 20;

    /**
     * @return array{data: array<int, array<string, mixed>>, total: int, prev_page_url: string|null, next_page_url: string|null}
     */
    public function listing(Model $commentable, ?User $viewer, bool $canModerate): array
    {
        $page = $commentable->comments()
            ->when(! $canModerate, fn ($query) => $query->visible())
            ->with('author:id,name')
            ->oldest('created_at')
            ->oldest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return [
            'data' => $page->getCollection()
                ->map(fn (Comment $comment) => [
                    'id' => $comment->id,
                    'body' => $comment->body,
                    'author' => $comment->authorShortName(),
                    'author_url' => $viewer !== null && $comment->user_id !== null
                        ? route('profile.show', $comment->user_id)
                        : null,
                    'created_at' => $comment->created_at->toIso8601String(),
                    'mine' => $viewer !== null && $comment->user_id === $viewer->id,
                    'hidden' => $comment->hidden_at !== null,
                ])
                ->values()
                ->all(),
            'total' => $page->total(),
            'prev_page_url' => $page->previousPageUrl(),
            'next_page_url' => $page->nextPageUrl(),
        ];
    }
}
