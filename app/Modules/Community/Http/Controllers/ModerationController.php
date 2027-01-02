<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\Comment;
use App\Modules\Community\Models\ContentReport;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    private const CONVERSATION_TYPE = 'conversation';

    private const REPORTS_LIMIT = 100;

    private const REPORTS_CHUNK = 200;

    private const CONVERSATION_MESSAGES_LIMIT = 20;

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

        // Se filtra antes de cortar: una denuncia de algo ya borrado no tapa las demás.
        $reports = collect();
        $query = ContentReport::query()
            ->whereNull('resolved_at')
            ->with(['reporter:id,name', 'reportable' => fn (MorphTo $morphTo) => $morphTo->morphWith([
                ForumReply::class => ['topic:id,slug'],
                WorkshopReview::class => ['workshop:id,name'],
                Comment::class => ['commentable'],
                ForumPhoto::class => ['photoable'],
                Conversation::class => ['buyer:id,name', 'seller:id,name'],
            ])])
            ->oldest('id');

        foreach ($query->lazy(self::REPORTS_CHUNK) as $report) {
            if ($reports->count() >= self::REPORTS_LIMIT) {
                break;
            }

            if ($this->reportableStillExists($report)) {
                $reports->push($report);
            }
        }

        $conversations = $reports->pluck('reportable')
            ->filter(fn ($content) => $content instanceof Conversation)
            ->unique('id')
            ->values();
        $messagesByConversation = $this->conversationMessages($conversations);

        return Inertia::render('Community/Reports', [
            'reports' => $reports->map(fn (ContentReport $report) => $this->present($report, $messagesByConversation))->values(),
        ]);
    }

    private function reportableStillExists(ContentReport $report): bool
    {
        $content = $report->reportable;

        if ($content === null) {
            return false;
        }

        return match (true) {
            $content instanceof Comment => $content->commentable !== null,
            $content instanceof ForumPhoto => $content->photoable !== null,
            $content instanceof Conversation => $content->buyer !== null && $content->seller !== null,
            default => true,
        };
    }

    /**
     * @param  Collection<int, Conversation>  $conversations
     * @return array<int, array<int, array{author: string, content: string, sent_at: string}>>
     */
    private function conversationMessages($conversations): array
    {
        if ($conversations->isEmpty()) {
            return [];
        }

        $ranked = DB::table('messages')
            ->selectRaw('id, conversation_id, sender_id, content, created_at, ROW_NUMBER() OVER (PARTITION BY conversation_id ORDER BY id DESC) as rn')
            ->whereIn('conversation_id', $conversations->pluck('id')->all());

        $rows = DB::query()
            ->fromSub($ranked, 'recent')
            ->where('rn', '<=', self::CONVERSATION_MESSAGES_LIMIT)
            ->orderBy('id')
            ->get();

        $senders = User::query()
            ->whereIn('id', $rows->pluck('sender_id')->unique()->all())
            ->get(['id', 'name'])
            ->keyBy('id');

        return $rows
            ->groupBy('conversation_id')
            ->map(fn ($group) => $group->map(fn ($row) => [
                'author' => $senders->get($row->sender_id)?->shortName() ?? 'Cuenta borrada',
                'content' => $row->content,
                'sent_at' => Carbon::parse($row->created_at)->toIso8601String(),
            ])->values()->all())
            ->all();
    }

    /**
     * @param  array<int, array<int, array{author: string, content: string, sent_at: string}>>  $messagesByConversation
     * @return array<string, mixed>
     */
    private function present(ContentReport $report, array $messagesByConversation): array
    {
        $content = $report->reportable;

        if ($content instanceof Conversation) {
            $names = $content->buyer->shortName().' y '.$content->seller->shortName();

            return [
                'id' => $report->id,
                'reason' => $report->reason,
                'reporter' => $report->reporter?->name ?? 'Cuenta borrada',
                'type' => self::CONVERSATION_TYPE,
                'content_id' => $content->id,
                'url' => null,
                'title' => null,
                'body' => null,
                'author' => $names,
                'messages' => $messagesByConversation[$content->id] ?? [],
            ];
        }

        return [
            'id' => $report->id,
            'reason' => $report->reason,
            'reporter' => $report->reporter?->name ?? 'Cuenta borrada',
            'type' => array_search($content::class, self::TYPES, true),
            'content_id' => $content->id,
            'url' => $this->urlOf($content),
            'title' => match (true) {
                $content instanceof ClubCar => $content->name(),
                $content instanceof WorkshopReview => 'Opinión en '.$content->workshop->name,
                $content instanceof Comment => $this->commentTitle($content),
                $content instanceof ForumPhoto => $this->photoTitle($content),
                default => $content->title,
            },
            'body' => match (true) {
                $content instanceof WorkshopReview => $content->comment,
                $content instanceof ForumPhoto => null,
                default => $content->body ?? $content->description,
            },
            'author' => $content->authorName(),
            'messages' => null,
        ];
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

        if ($type === self::CONVERSATION_TYPE) {
            Conversation::findOrFail($id)->reports()->whereNull('resolved_at')->update(['resolved_at' => now()]);

            return back()->with('success', 'Denuncia revisada.');
        }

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
