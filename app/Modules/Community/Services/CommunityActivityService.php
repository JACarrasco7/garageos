<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Community\Models\UserFollow;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Mezcla lo último de foro, rutas, quedadas y club, con los ocultos y cancelados fuera.
 */
class CommunityActivityService
{
    public const LIMIT = 20;

    public const PER_SOURCE = 20;

    public const TAB_ALL = 'all';

    public const TAB_FOLLOWING = 'following';

    public const TABS = [self::TAB_ALL, self::TAB_FOLLOWING];

    public const TYPES = [
        'topic' => 'Tema del foro',
        'reply' => 'Respuesta del foro',
        'route' => 'Ruta nueva',
        'meetup' => 'Quedada próxima',
        'car' => 'Coche del club',
    ];

    /**
     * @return array{
     *     brandBlocks: array<int, array{brand: string, items: array<int, array<string, mixed>>}>,
     *     items: array<int, array<string, mixed>>
     * }
     */
    public function feed(User $viewer, bool $onlyFollowing = false): array
    {
        $authorIds = $onlyFollowing ? $this->followedAuthorIds($viewer) : null;

        if ($authorIds === []) {
            return ['brandBlocks' => [], 'items' => []];
        }

        $recent = collect()
            ->concat($this->forumItems($viewer, $authorIds))
            ->concat($this->routes($viewer, $authorIds))
            ->concat($this->meetups($viewer, $authorIds))
            ->concat($this->cars($viewer, $authorIds))
            ->sort(fn (array $left, array $right) => [$right['at'], $right['id']] <=> [$left['at'], $left['id']])
            ->take(self::LIMIT)
            ->values();

        $brands = $this->brandsOf($viewer);
        $grouped = [];
        $rest = [];

        foreach ($recent as $item) {
            $key = $item['brand'] !== null ? $this->normalize((string) $item['brand']) : null;

            if ($key !== null && isset($brands[$key])) {
                $grouped[$key][] = $item;
            } else {
                $rest[] = $item;
            }
        }

        $brandBlocks = [];

        foreach ($brands as $key => $brand) {
            if (! empty($grouped[$key])) {
                $brandBlocks[] = ['brand' => $brand, 'items' => $this->present($grouped[$key])];
            }
        }

        return ['brandBlocks' => $brandBlocks, 'items' => $this->present($rest)];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function forumItems(User $viewer, ?array $authorIds): Collection
    {
        $topics = $this->topics($viewer, $authorIds)->keyBy('topic_id');
        $replies = $this->replies($viewer, $authorIds)
            ->groupBy('topic_id')
            ->map(fn (Collection $group) => [...$group->first(), 'replies_count' => $group->count()]);

        // El tema nuevo y sus respuestas comparten una sola entrada.
        return $replies->values()->concat($topics->except($replies->keys()->all())->values());
    }

    /** @return array<int, int> */
    private function followedAuthorIds(User $viewer): array
    {
        return UserFollow::query()
            ->where('follower_id', $viewer->id)
            ->pluck('followed_id')
            ->all();
    }

    /**
     * @param  array<int, int>|null  $authorIds
     */
    private function onlyAuthors(Builder $query, ?array $authorIds, string $column): Builder
    {
        return $authorIds === null ? $query : $query->whereIn($column, $authorIds);
    }

    /**
     * @param  array<int, int>|null  $authorIds
     * @return Collection<int, array<string, mixed>>
     */
    private function topics(User $viewer, ?array $authorIds = null): Collection
    {
        $query = $this->visibleAuthors(
            ForumTopic::visible()
                ->select(['id', 'user_id', 'slug', 'title', 'brand', 'created_at'])
                ->with('author:id,name'),
            $viewer,
        );

        return $this->onlyAuthors($query, $authorIds, 'forum_topics.user_id')
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_SOURCE)
            ->get()
            ->map(fn (ForumTopic $topic) => [
                ...$this->item(
                    'topic',
                    $topic->title,
                    $topic,
                    route('community.show', $topic->slug),
                    $topic->created_at,
                    $topic->brand,
                ),
                'topic_id' => $topic->id,
            ]);
    }

    /**
     * @param  array<int, int>|null  $authorIds
     * @return Collection<int, array<string, mixed>>
     */
    private function replies(User $viewer, ?array $authorIds = null): Collection
    {
        $query = $this->visibleAuthors(
            ForumReply::query()
                ->select(['id', 'topic_id', 'user_id', 'created_at'])
                ->whereNull('forum_replies.hidden_at')
                ->whereHas('topic', fn (Builder $query) => $query->whereNull('forum_topics.hidden_at'))
                ->with(['author:id,name', 'topic:id,slug,title,brand']),
            $viewer,
        );

        return $this->onlyAuthors($query, $authorIds, 'forum_replies.user_id')
            ->latest('forum_replies.created_at')
            ->latest('forum_replies.id')
            ->limit(self::PER_SOURCE)
            ->get()
            ->filter(fn (ForumReply $reply) => $reply->topic !== null)
            ->map(fn (ForumReply $reply) => [
                ...$this->item(
                    'reply',
                    $reply->topic->title,
                    $reply,
                    route('community.show', $reply->topic->slug),
                    $reply->created_at,
                    $reply->topic->brand,
                ),
                'topic_id' => $reply->topic_id,
            ]);
    }

    /**
     * @param  array<int, int>|null  $authorIds
     * @return Collection<int, array<string, mixed>>
     */
    private function routes(User $viewer, ?array $authorIds = null): Collection
    {
        $query = $this->visibleAuthors(
            TripRoute::visible()
                ->select(['id', 'user_id', 'title', 'created_at'])
                ->with('author:id,name'),
            $viewer,
        );

        return $this->onlyAuthors($query, $authorIds, 'trip_routes.user_id')
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_SOURCE)
            ->get()
            ->map(fn (TripRoute $route) => $this->item(
                'route',
                $route->title,
                $route,
                route('trips.routes.show', $route),
                $route->created_at,
            ));
    }

    /**
     * @param  array<int, int>|null  $authorIds
     * @return Collection<int, array<string, mixed>>
     */
    private function meetups(User $viewer, ?array $authorIds = null): Collection
    {
        $query = $this->visibleAuthors(
            Meetup::visible()
                ->select(['id', 'user_id', 'title', 'starts_at', 'created_at'])
                ->whereNull('cancelled_at')
                ->where('starts_at', '>=', now())
                ->with('author:id,name'),
            $viewer,
        );

        return $this->onlyAuthors($query, $authorIds, 'meetups.user_id')
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_SOURCE)
            ->get()
            ->map(fn (Meetup $meetup) => $this->item(
                'meetup',
                $meetup->title,
                $meetup,
                route('trips.meetups.show', $meetup),
                $meetup->created_at,
                when: $meetup->starts_at,
            ));
    }

    /**
     * @param  array<int, int>|null  $authorIds
     * @return Collection<int, array<string, mixed>>
     */
    private function cars(User $viewer, ?array $authorIds = null): Collection
    {
        $query = $this->visibleAuthors(
            ClubCar::visible()
                ->select(['id', 'vehicle_id', 'user_id', 'created_at'])
                ->with(['author:id,name', 'vehicle:id,brand,model']),
            $viewer,
        );

        return $this->onlyAuthors($query, $authorIds, 'club_cars.user_id')
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_SOURCE)
            ->get()
            ->map(fn (ClubCar $car) => $this->item(
                'car',
                $car->name(),
                $car,
                route('club.show', $car),
                $car->created_at,
                $car->vehicle->brand,
            ));
    }

    /**
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    private function visibleAuthors(Builder $query, User $viewer): Builder
    {
        return $query->whereDoesntHave('author', fn (Builder $author) => $author
            ->where('profile_hidden', true)
            ->where('id', '!=', $viewer->id));
    }

    /** @return array<string, string> */
    private function brandsOf(User $viewer): array
    {
        return Vehicle::query()
            ->whereHas('garage', fn (Builder $query) => $query->where('user_id', $viewer->id))
            ->orderBy('brand')
            ->pluck('brand')
            ->unique()
            ->mapWithKeys(fn (string $brand) => [$this->normalize($brand) => $brand])
            ->all();
    }

    private function normalize(string $brand): string
    {
        return mb_strtolower(trim($brand));
    }

    /** @return array<string, mixed> */
    private function item(
        string $type,
        string $title,
        ForumTopic|ForumReply|TripRoute|Meetup|ClubCar $model,
        string $url,
        \DateTimeInterface $at,
        ?string $brand = null,
        ?\DateTimeInterface $when = null,
    ): array {
        return [
            'type' => $type,
            'type_label' => self::TYPES[$type],
            'title' => $title,
            'author' => $model->authorShortName(),
            'url' => $url,
            'when' => ($when ?? $at)->toIso8601String(),
            'brand' => $brand,
            'at' => $at->getTimestamp(),
            'id' => $model->getKey(),
        ];
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function present(iterable $items): array
    {
        $result = [];

        foreach ($items as $item) {
            $presented = [
                'type' => $item['type'],
                'type_label' => $item['type_label'],
                'title' => $item['title'],
                'author' => $item['author'],
                'url' => $item['url'],
                'when' => $item['when'],
            ];

            if (isset($item['replies_count'])) {
                $presented['replies_count'] = $item['replies_count'];
            }

            $result[] = $presented;
        }

        return $result;
    }
}
