<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ModerationController extends Controller
{
    private const TYPES = [
        'topic' => ForumTopic::class,
        'reply' => ForumReply::class,
        'comment' => Comment::class,
        'photo' => ForumPhoto::class,
        'route' => TripRoute::class,
        'meetup' => Meetup::class,
        'car' => ClubCar::class,
        'review' => WorkshopReview::class,
    ];

    public function report(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        self::TYPES[$data['type']]::visible()->findOrFail($data['id'])->reports()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['reason' => $data['reason']],
        );

        return back()->with('success', 'Denuncia enviada');
    }

    public function index(): Response
    {
        Gate::authorize('moderate-community');

        return Inertia::render('Community/Reports', [
            'reports' => ContentReport::whereNull('resolved_at')
                ->with(['reporter:id,name', 'reportable' => fn (MorphTo $morphTo) => $morphTo->morphWith([
                    ForumReply::class => ['topic:id,slug'],
                    WorkshopReview::class => ['workshop:id,name'],
                    Comment::class => ['commentable'],
                    ForumPhoto::class => ['photoable'],
                ])])
                ->oldest()
                ->limit(100)
                ->get()
                ->filter(fn (ContentReport $report) => $report->reportable !== null
                    && (! $report->reportable instanceof Comment || $report->reportable->commentable !== null)
                    && (! $report->reportable instanceof ForumPhoto || $report->reportable->photoable !== null))
                ->map(fn (ContentReport $report) => [
                    'id' => $report->id,
                    'reason' => $report->reason,
                    'reporter' => $report->reporter->name,
                    'type' => array_search($report->reportable::class, self::TYPES, true),
                    'content_id' => $report->reportable->id,
                    'url' => $this->urlOf($report->reportable),
                    'title' => match (true) {
                        $report->reportable instanceof ClubCar => $report->reportable->name(),
                        $report->reportable instanceof WorkshopReview => 'Opinión en '.$report->reportable->workshop->name,
                        $report->reportable instanceof Comment => $this->commentTitle($report->reportable),
                        $report->reportable instanceof ForumPhoto => $this->photoTitle($report->reportable),
                        default => $report->reportable->title,
                    },
                    'body' => match (true) {
                        $report->reportable instanceof WorkshopReview => $report->reportable->comment,
                        $report->reportable instanceof ForumPhoto => null,
                        default => $report->reportable->body ?? $report->reportable->description,
                    },
                    'author' => $report->reportable->authorName(),
                ])->values(),
        ]);
    }

    private function urlOf(Model $content): string
    {
        return match ($content::class) {
            ForumTopic::class => route('community.show', $content),
            ForumReply::class => route('community.show', $content->topic),
            ForumPhoto::class => route('community.photos.show', $content),
            Comment::class => $this->urlOf($content->commentable),
            TripRoute::class => route('trips.routes.show', $content),
            Meetup::class => route('trips.meetups.show', $content),
            ClubCar::class => route('club.show', $content),
            WorkshopReview::class => route('workshops.public.show', $content->workshop_id),
        };
    }

    private function commentTitle(Comment $comment): string
    {
        $parent = $comment->commentable;

        if ($parent === null) {
            return 'Comentario';
        }

        return match ($parent::class) {
            TripRoute::class => 'Comentario en la ruta '.$parent->title,
            Meetup::class => 'Comentario en la quedada '.$parent->title,
            ClubCar::class => 'Comentario en un coche del club',
            default => 'Comentario',
        };
    }

    private function photoTitle(ForumPhoto $photo): string
    {
        return match (true) {
            $photo->photoable instanceof Meetup => 'Foto en la quedada '.$photo->photoable->title,
            $photo->photoable instanceof TripRoute => 'Foto en la ruta '.$photo->photoable->title,
            $photo->photoable instanceof ForumReply => 'Foto en una respuesta del foro',
            $photo->photoable instanceof ForumTopic => 'Foto en el tema '.$photo->photoable->title,
            default => 'Foto',
        };
    }

    public function visibility(Request $request, string $type, int $id): RedirectResponse
    {
        Gate::authorize('moderate-community');

        $hidden = $request->validate(['hidden' => ['required', 'boolean']])['hidden'];
        $content = self::TYPES[$type]::findOrFail($id);

        $content->forceFill(['hidden_at' => $hidden ? now() : null])->save();
        $content->reports()->whereNull('resolved_at')->update(['resolved_at' => now()]);

        if ($content instanceof ForumReply) {
            $content->topic->refreshActivity();
        }

        return back()->with('success', $hidden ? 'Oculto para todos.' : 'Visible.');
    }

    public function lock(Request $request, ForumTopic $topic): RedirectResponse
    {
        Gate::authorize('moderate-community');

        $locked = $request->validate(['locked' => ['required', 'boolean']])['locked'];
        $topic->forceFill(['locked_at' => $locked ? now() : null])->save();

        return back()->with('success', $locked ? 'Tema cerrado.' : 'Tema abierto.');
    }
}
