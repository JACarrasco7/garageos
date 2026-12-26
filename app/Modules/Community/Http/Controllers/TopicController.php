<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TopicController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(array_keys(ForumTopic::CATEGORIES))],
            'brand' => ['nullable', 'string', 'max:50'],
        ]);

        $like = '%'.mb_strtolower($filters['search'] ?? '').'%';

        $topics = ForumTopic::visible()
            ->with('author:id,name')
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->whereRaw('LOWER(brand) = ?', [mb_strtolower($brand)]))
            ->when($filters['search'] ?? null, fn ($query) => $query->where(fn ($q) => $q
                ->whereRaw('LOWER(title) LIKE ?', [$like])
                ->orWhereRaw('LOWER(body) LIKE ?', [$like])
                ->orWhereRaw('LOWER(model) LIKE ?', [$like])))
            ->orderByDesc('last_activity_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ForumTopic $topic) => $this->summary($topic));

        return Inertia::render('Community/Index', [
            'topics' => $topics,
            'categories' => ForumTopic::CATEGORIES,
            'filters' => $filters,
            'myBrands' => $this->ownVehicles($request)->pluck('brand')->unique()->values(),
        ]);
    }

    public function show(Request $request, ForumTopic $topic): Response
    {
        $canModerate = Gate::allows('moderate-community');
        abort_if($topic->hidden_at && ! $canModerate, 404);

        $userId = $request->user()->id;
        $replies = $topic->replies()
            ->when(! $canModerate, fn ($query) => $query->visible())
            ->with('author:id,name')
            ->oldest()
            ->paginate(50);

        return Inertia::render('Community/Show', [
            'topic' => [
                ...$this->summary($topic),
                'body' => $topic->body,
                'locked' => $topic->locked_at !== null,
                'hidden' => $topic->hidden_at !== null,
                'mine' => $topic->user_id === $userId,
            ],
            'replies' => $replies->through(fn (ForumReply $reply) => [
                'id' => $reply->id,
                'body' => $reply->body,
                'author' => $reply->authorName(),
                'created_at' => $reply->created_at->toIso8601String(),
                'mine' => $reply->user_id === $userId,
                'hidden' => $reply->hidden_at !== null,
            ]),
            'canModerate' => $canModerate,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Community/Form', [
            'categories' => ForumTopic::CATEGORIES,
            'vehicles' => $this->ownVehicles($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $topic = ForumTopic::create([
            ...$this->validated($request),
            'user_id' => $request->user()->id,
            'last_activity_at' => now(),
        ]);

        return redirect()->route('community.show', $topic)->with('success', 'Tema publicado.');
    }

    public function edit(Request $request, ForumTopic $topic): Response
    {
        Gate::authorize('update-content', $topic);

        return Inertia::render('Community/Form', [
            'categories' => ForumTopic::CATEGORIES,
            'vehicles' => $this->ownVehicles($request),
            'topic' => $topic->only(['id', 'category', 'brand', 'model', 'title', 'body']),
        ]);
    }

    public function update(Request $request, ForumTopic $topic): RedirectResponse
    {
        Gate::authorize('update-content', $topic);

        $topic->update($this->validated($request));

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
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
        ]);
    }

    private function summary(ForumTopic $topic): array
    {
        return [
            ...$topic->only(['id', 'title', 'category', 'brand', 'model', 'replies_count']),
            'author' => $topic->authorName(),
            'created_at' => $topic->created_at->toIso8601String(),
            'last_activity_at' => $topic->last_activity_at->toIso8601String(),
        ];
    }

    private function ownVehicles(Request $request)
    {
        return Vehicle::whereHas('garage', fn ($query) => $query->where('user_id', $request->user()->id))
            ->orderBy('brand')
            ->get(['id', 'brand', 'model']);
    }
}
