<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Http\Requests\SimilarTopicsRequest;
use App\Modules\Community\Http\Requests\TopicFiltersRequest;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Services\ForumFollowService;
use App\Modules\Community\Services\SimilarTopicsService;
use App\Modules\Maintenance\Models\VehicleIssue;
use App\Modules\Vehicle\Models\Vehicle;
use App\Support\Analytics;
use App\Support\Seo;
use App\Support\VehicleModelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TopicController extends Controller
{
    private const INDEX_META = [
        'title' => 'Foro de coches',
        'description' => 'Preguntas y respuestas sobre averías, mantenimiento y modificaciones de coches, contadas por sus dueños.',
    ];

    public function __construct(private readonly ForumFollowService $follows) {}

    public function index(TopicFiltersRequest $request): Response
    {
        $filters = $request->validated();
        $userId = $request->user()?->id;
        $filters['solved'] = $request->boolean('solved');
        $filters['unanswered'] = $request->boolean('unanswered');
        $filters['mine'] = $userId !== null && $request->boolean('mine');
        $filters['following'] = $userId !== null && $request->boolean('following');

        $like = '%'.mb_strtolower($filters['search'] ?? '').'%';

        $topics = ForumTopic::visible()
            ->with('author:id,name')
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->whereRaw('LOWER(brand) = ?', [mb_strtolower($brand)]))
            ->when($filters['solved'], fn ($query) => $query->whereNotNull('solution_reply_id'))
            ->when($filters['unanswered'], fn ($query) => $query->where('replies_count', 0))
            ->when($filters['mine'], fn ($query) => $query->where('user_id', $userId))
            ->when($filters['following'], fn ($query) => $query->whereHas('follows', fn ($follows) => $follows
                ->where('user_id', $userId)
                ->where('following', true)))
            ->when($filters['search'] ?? null, fn ($query) => $query->where(fn ($q) => $q
                ->whereRaw('LOWER(title) LIKE ?', [$like])
                ->orWhereRaw('LOWER(body) LIKE ?', [$like])
                ->orWhereRaw('LOWER(model) LIKE ?', [$like])))
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ForumTopic $topic) => $this->summary($topic));

        $vehicles = $this->ownVehicles($request);
        $hasFilters = $filters['solved'] || $filters['unanswered'] || $filters['mine'] || $filters['following'];
        foreach (['search', 'category', 'brand'] as $key) {
            $hasFilters = $hasFilters || filled($filters[$key] ?? null);
        }

        return Inertia::render('Community/Index', [
            'meta' => [
                ...self::INDEX_META,
                'canonical' => route('community.index'),
                // Las búsquedas y listados filtrados no se indexan; un foro vacío tampoco.
                'private' => $hasFilters || $topics->total() === 0,
                'jsonld' => [Seo::breadcrumbs([
                    ['name' => 'Inicio', 'url' => url('/')],
                    ['name' => 'Foro', 'url' => route('community.index')],
                ])],
            ],
            'topics' => $topics,
            'categories' => ForumTopic::CATEGORIES,
            'filters' => $filters,
            'myBrands' => $vehicles->pluck('brand')->unique()->values(),
            'myModels' => $vehicles
                ->map(fn (Vehicle $vehicle) => [
                    'label' => "{$vehicle->brand} {$vehicle->model}",
                    'url' => VehicleModelPage::url($vehicle->brand, $vehicle->model),
                ])
                ->filter(fn (array $item) => $item['url'] !== null)
                ->unique('url')
                ->values(),
        ]);
    }

    public function similar(SimilarTopicsRequest $request, SimilarTopicsService $similar): JsonResponse
    {
        $data = $request->validated();

        $topics = $similar->find(
            $data['title'],
            $data['brand'] ?? null,
            $data['model'] ?? null,
            isset($data['exclude']) ? (int) $data['exclude'] : null,
        );

        return response()->json([
            'topics' => $topics->map(fn (ForumTopic $topic) => [
                ...$topic->summaryData(),
                'url' => route('community.show', $topic),
            ])->values(),
        ]);
    }

    public function show(Request $request, ForumTopic $topic): Response|RedirectResponse
    {
        $user = $request->user();
        $canModerate = $user !== null && Gate::allows('moderate-community');
        abort_if($topic->hidden_at && ! $canModerate, 404);

        // Los enlaces antiguos con el número llevan a la dirección legible.
        if (ctype_digit((string) $request->route()->originalParameter('topic'))) {
            return redirect()->route('community.show', $topic, 301);
        }

        $topic->loadMissing(['author:id,name', 'author.clubCar.vehicle', 'photos']);

        $userId = $user?->id;
        $replies = $this->withReplyDetails($topic->replies(), $canModerate, $userId)
            ->oldest()
            ->paginate(50);

        $solution = $topic->solution_reply_id
            ? $this->withReplyDetails($topic->solutionReply(), $canModerate, $userId)->first()
            : null;

        $withCarLink = $userId !== null;
        $replyPayload = $replies->through(fn (ForumReply $reply) => $this->replyData($reply, $topic, $userId, $withCarLink));
        $jsonld = $topic->hidden_at === null ? [
            $this->discussionSchema($topic, $replyPayload),
            Seo::breadcrumbs([
                ['name' => 'Inicio', 'url' => url('/')],
                ['name' => 'Foro', 'url' => route('community.index')],
                ['name' => $topic->title, 'url' => route('community.show', $topic)],
            ]),
        ] : [];

        return Inertia::render('Community/Show', [
            'meta' => [
                'title' => "{$topic->title} · Foro",
                'description' => Str::limit(Str::squish($topic->body), 155),
                'canonical' => route('community.show', $topic),
                'type' => 'article',
                'private' => $topic->hidden_at !== null,
                'jsonld' => $jsonld,
            ],
            'topic' => [
                ...$this->summary($topic),
                'model_url' => VehicleModelPage::url($topic->brand, $topic->model),
                'body' => $topic->body,
                'photos' => $topic->photoList(),
                'author_url' => $withCarLink && $topic->user_id ? route('profile.show', $topic->user_id) : null,
                'car' => $this->carOf($topic, $withCarLink),
                'locked' => $topic->locked_at !== null,
                'hidden' => $topic->hidden_at !== null,
                'mine' => $userId !== null && $topic->user_id === $userId,
                'following' => $userId !== null && $this->follows->isFollowing($topic, $userId),
                'can_mark_solution' => $userId !== null && ($topic->user_id === $userId || $canModerate),
            ],
            'issue' => $this->issueOffer($topic, $userId),
            'solution' => $solution ? $this->replyData($solution, $topic, $userId, $withCarLink) : null,
            'replies' => $replyPayload,
            'canModerate' => $canModerate,
        ]);
    }

    /** Los botones de participar llevan aquí: piden cuenta y devuelven al tema. */
    public function enter(ForumTopic $topic): RedirectResponse
    {
        abort_if($topic->hidden_at && ! Gate::allows('moderate-community'), 404);

        return redirect()->route('community.show', $topic);
    }

    public function create(Request $request): Response
    {
        $asked = $request->validate([
            'brand' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:80'],
            'engine' => ['nullable', 'string', 'max:80'],
            'km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'issue' => ['nullable', 'integer'],
        ]);
        $issue = $this->ownIssue($request, $asked['issue'] ?? null);

        return Inertia::render('Community/Form', [
            'categories' => ForumTopic::CATEGORIES,
            'vehicles' => $this->ownVehicles($request),
            'initial' => $issue ? $this->initialFromIssue($issue) : [
                'issue_id' => null,
                'category' => 'averias',
                'brand' => $asked['brand'] ?? '',
                'model' => $asked['model'] ?? '',
                'engine' => $asked['engine'] ?? '',
                'km' => $asked['km'] ?? null,
                'title' => '',
                'body' => '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $photos = $request->validate(ForumTopic::PHOTO_RULES)['photos'] ?? [];

        $topic = DB::transaction(function () use ($request, $data, $photos) {
            $topic = ForumTopic::create([
                ...Arr::except($data, ['issue_id']),
                'vehicle_issue_id' => $data['issue_id'] ?? null,
                'user_id' => $request->user()->id,
                'last_activity_at' => now(),
            ]);
            $topic->addPhotos($photos);
            $this->follows->ensureFollowing($topic, $request->user()->id);

            return $topic;
        });

        Analytics::record(Analytics::TOPIC_PUBLISHED);

        return redirect()->route('community.show', $topic)->with('success', 'Tema publicado.');
    }

    public function edit(Request $request, ForumTopic $topic): Response
    {
        Gate::authorize('update-content', $topic);

        return Inertia::render('Community/Form', [
            'categories' => ForumTopic::CATEGORIES,
            'vehicles' => $this->ownVehicles($request),
            'topic' => $topic->only(['id', 'category', 'brand', 'model', 'engine', 'km', 'title', 'body']),
        ]);
    }

    public function update(Request $request, ForumTopic $topic): RedirectResponse
    {
        Gate::authorize('update-content', $topic);

        $topic->update(Arr::except($this->validated($request), ['issue_id']));

        return redirect()->route('community.show', $topic)->with('success', 'Tema guardado.');
    }

    public function destroy(ForumTopic $topic): RedirectResponse
    {
        Gate::authorize('update-content', $topic);

        if ($topic->replies()->exists()) {
            return back()->with('error', 'Ya tiene respuestas: puedes editarlo, pero no borrarlo.');
        }

        $topic->delete();

        return redirect()->route('community.index')->with('success', 'Tema borrado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'category' => ['required', Rule::in(array_keys(ForumTopic::CATEGORIES))],
            'brand' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:80'],
            'engine' => ['nullable', 'string', 'max:80'],
            'km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'issue_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicle_issues', 'id')->whereIn('vehicle_id', $this->ownVehicles($request)->pluck('id')),
            ],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
        ]);
    }

    /**
     * La avería solo se puede enlazar desde el tema si es de un coche del autor.
     */
    private function ownIssue(Request $request, ?int $issueId): ?VehicleIssue
    {
        if (! $issueId) {
            return null;
        }

        return VehicleIssue::with('vehicle.specs')
            ->whereKey($issueId)
            ->whereHas('vehicle.garage', fn ($query) => $query->where('user_id', $request->user()->id))
            ->firstOrFail();
    }

    /**
     * Marca, modelo, motor y km de la avería. Nada de matrícula ni datos privados.
     */
    private function initialFromIssue(VehicleIssue $issue): array
    {
        $vehicle = $issue->vehicle;

        return [
            'issue_id' => $issue->id,
            'category' => 'averias',
            'brand' => $vehicle->brand,
            'model' => $vehicle->model,
            'engine' => $vehicle->engineLabel() ?? '',
            'km' => $issue->km,
            'title' => $issue->title,
            'body' => $issue->description ?? '',
        ];
    }

    /**
     * Cuando la avería enlazada sigue abierta y ya hay solución, al autor se le ofrece
     * guardarla como trabajo en el coche. A los demás no se les enseña nada de la avería.
     */
    private function issueOffer(ForumTopic $topic, ?int $userId): ?array
    {
        if ($userId === null || $topic->user_id !== $userId || ! $topic->isSolved()) {
            return null;
        }

        $issue = $topic->vehicleIssue()
            ->whereNull('closed_at')
            ->whereHas('vehicle.garage', fn ($query) => $query->where('user_id', $userId))
            ->first();

        if (! $issue) {
            return null;
        }

        return [
            'id' => $issue->id,
            'vehicle_id' => $issue->vehicle_id,
            'title' => $issue->title,
            'km' => $issue->km,
            'url' => route('maintenance.create', ['vehicle' => $issue->vehicle_id, 'issue' => $issue->id]),
        ];
    }

    private function summary(ForumTopic $topic): array
    {
        return $topic->summaryData();
    }

    /**
     * Datos estructurados del tema con lo que se ve en la página: sin valoraciones inventadas.
     */
    private function discussionSchema(ForumTopic $topic, LengthAwarePaginator $replies): array
    {
        $url = route('community.show', $topic);
        $comments = $replies->getCollection()
            ->reject(fn (array $reply) => $reply['hidden'])
            ->map(fn (array $reply) => [
                '@type' => 'Comment',
                'text' => $reply['body'],
                'author' => ['@type' => 'Person', 'name' => $reply['author']],
                'dateCreated' => $reply['created_at'],
            ])
            ->values()
            ->all();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            'headline' => $topic->title,
            'text' => $topic->body,
            'url' => $url,
            'mainEntityOfPage' => $url,
            'datePublished' => $topic->created_at->toIso8601String(),
            'dateModified' => $topic->last_activity_at?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $topic->authorShortName()],
            'inLanguage' => 'es-ES',
            'commentCount' => $replies->total(),
            ...($comments !== [] ? ['comment' => $comments] : []),
        ];
    }

    private function withReplyDetails(Builder|Relation $query, bool $canModerate, ?int $userId): Builder|Relation
    {
        return $query
            ->when(! $canModerate, fn ($query) => $query->visible())
            ->with(['author:id,name', 'author.clubCar.vehicle', 'photos'])
            ->withCount('helpfulVotes as helpful_count')
            ->when($userId !== null, fn ($query) => $query->withExists([
                'helpfulVotes as helpful_by_me' => fn ($votes) => $votes->where('user_id', $userId),
            ]));
    }

    private function replyData(ForumReply $reply, ForumTopic $topic, ?int $userId, bool $withCarLink): array
    {
        return [
            'id' => $reply->id,
            'body' => $reply->body,
            'photos' => $reply->photoList(),
            'car' => $this->carOf($reply, $withCarLink),
            'author' => $reply->authorShortName(),
            'author_url' => $withCarLink && $reply->user_id ? route('profile.show', $reply->user_id) : null,
            'created_at' => $reply->created_at->toIso8601String(),
            'mine' => $userId !== null && $reply->user_id === $userId,
            'hidden' => $reply->hidden_at !== null,
            'solution' => $reply->id === $topic->solution_reply_id,
            'helpful_count' => (int) ($reply->helpful_count ?? 0),
            'helpful' => (bool) ($reply->helpful_by_me ?? false),
        ];
    }

    /** El coche del club de quien escribe, solo marca y modelo (y el enlace si hay sesión). */
    private function carOf(ForumTopic|ForumReply $content, bool $withLink): ?array
    {
        $car = $content->author?->clubCar;

        if (! $car) {
            return null;
        }

        return $withLink
            ? ['id' => $car->id, 'name' => $car->name()]
            : ['name' => $car->name()];
    }

    private function ownVehicles(Request $request): Collection
    {
        $user = $request->user();

        if (! $user) {
            return collect();
        }

        return Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('brand')
            ->get(['id', 'brand', 'model']);
    }
}
