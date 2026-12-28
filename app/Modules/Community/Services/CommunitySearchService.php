<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Models\TripRoute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Busca a la vez en el foro, las rutas, las quedadas y el club, respetando lo que cada uno puede ver.
 */
class CommunitySearchService
{
    public const MIN_LENGTH = 2;

    public const MAX_LENGTH = 100;

    public const PER_GROUP = 10;

    public const SHORT_QUERY_MESSAGE = 'Escribe al menos 2 letras para buscar.';

    public const GROUPS = [
        'topics' => 'Temas del foro',
        'replies' => 'Respuestas del foro',
        'routes' => 'Rutas',
        'meetups' => 'Quedadas',
        'cars' => 'Coches del club',
    ];

    public const TYPES = [
        'topic' => 'Tema del foro',
        'reply' => 'Respuesta del foro',
        'route' => 'Ruta',
        'meetup' => 'Quedada',
        'car' => 'Coche del club',
    ];

    public static function normalize(string $term): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $term));
    }

    public static function isTooShort(string $term): bool
    {
        return mb_strlen($term) < self::MIN_LENGTH;
    }

    /**
     * @return array<int, array{type: string, label: string, items: array<int, array<string, mixed>>}>
     */
    public function search(User $viewer, string $query): array
    {
        $query = self::normalize($query);
        $like = $this->likePattern($query);

        $topics = $this->topics($viewer, $like);
        $replies = $this->replies($viewer, $like, $topics->pluck('id')->all());

        $groups = [
            'topics' => $topics
                ->map(fn (ForumTopic $topic) => $this->item(
                    'topic',
                    $topic->title,
                    $topic,
                    route('community.show', $topic->slug),
                    $topic->created_at,
                ))
                ->all(),
            'replies' => $replies
                ->map(fn (ForumReply $reply) => [
                    ...$this->item(
                        'reply',
                        $reply->topic->title,
                        $reply,
                        route('community.show', $reply->topic->slug),
                        $reply->created_at,
                    ),
                    'excerpt' => Str::limit(Str::squish($reply->body), 120),
                ])
                ->all(),
            'routes' => $this->routes($viewer, $like)
                ->map(fn (TripRoute $route) => $this->item(
                    'route',
                    $route->title,
                    $route,
                    route('trips.routes.show', $route),
                    $route->created_at,
                ))
                ->all(),
            'meetups' => $this->meetups($viewer, $like)
                ->map(fn (Meetup $meetup) => [
                    ...$this->item(
                        'meetup',
                        $meetup->title,
                        $meetup,
                        route('trips.meetups.show', $meetup),
                        $meetup->starts_at,
                    ),
                    'past' => $meetup->starts_at->isPast(),
                    'cancelled' => $meetup->cancelled_at !== null,
                ])
                ->all(),
            'cars' => $this->cars($viewer, $like)
                ->map(fn (ClubCar $car) => $this->item(
                    'car',
                    $car->name(),
                    $car,
                    route('club.show', $car),
                    $car->created_at,
                ))
                ->all(),
        ];

        $result = [];

        foreach ($groups as $type => $items) {
            if ($items !== []) {
                $result[] = ['type' => $type, 'label' => self::GROUPS[$type], 'items' => $items];
            }
        }

        return $result;
    }

    /** @return Collection<int, ForumTopic> */
    private function topics(User $viewer, string $like): Collection
    {
        return ForumTopic::visible()
            ->withVisibleAuthor($viewer)
            ->with('author:id,name')
            ->where(fn (Builder $query) => $this->matches($query, ['title', 'body'], $like))
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /**
     * Un solo resultado por tema, el de la respuesta más reciente, y sin repetir temas ya listados.
     *
     * @param  array<int, int>  $excludeTopicIds
     * @return Collection<int, ForumReply>
     */
    private function replies(User $viewer, string $like, array $excludeTopicIds): Collection
    {
        $latestIds = ForumReply::query()
            ->selectRaw('MAX(id)')
            ->whereNull('hidden_at')
            ->withVisibleAuthor($viewer)
            ->where(fn (Builder $query) => $this->matches($query, ['forum_replies.body'], $like))
            ->whereHas('topic', fn (Builder $query) => $query->whereNull('forum_topics.hidden_at'))
            ->groupBy('topic_id');

        return ForumReply::query()
            ->select(['id', 'topic_id', 'user_id', 'body', 'created_at'])
            ->whereNull('hidden_at')
            ->withVisibleAuthor($viewer)
            ->whereIn('id', $latestIds)
            ->when($excludeTopicIds !== [], fn (Builder $query) => $query->whereNotIn('topic_id', $excludeTopicIds))
            ->whereHas('topic', fn (Builder $query) => $query->whereNull('forum_topics.hidden_at'))
            ->with(['author:id,name', 'topic:id,slug,title'])
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get()
            ->filter(fn (ForumReply $reply) => $reply->topic !== null)
            ->values();
    }

    /** @return Collection<int, TripRoute> */
    private function routes(User $viewer, string $like): Collection
    {
        return TripRoute::visible()
            ->withVisibleAuthor($viewer)
            ->with('author:id,name')
            ->where(function (Builder $query) use ($like) {
                $this->matches($query, ['title', 'region'], $like)
                    ->orWhereRaw("LOWER(CAST(tags AS TEXT)) LIKE ? ESCAPE '!'", [$like]);
            })
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /** @return Collection<int, Meetup> */
    private function meetups(User $viewer, string $like): Collection
    {
        return Meetup::visible()
            ->withVisibleAuthor($viewer)
            ->with('author:id,name')
            ->where(fn (Builder $query) => $this->matches($query, ['title', 'city', 'place'], $like))
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /** @return Collection<int, ClubCar> */
    private function cars(User $viewer, string $like): Collection
    {
        return ClubCar::visible()
            ->withVisibleAuthor($viewer)
            ->with(['author:id,name', 'vehicle:id,brand,model,commercial_name'])
            ->whereHas('vehicle', fn (Builder $vehicle) => $vehicle
                ->where(fn (Builder $query) => $this->matches($query, ['brand', 'model', 'commercial_name'], $like)))
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function matches(Builder $query, array $columns, string $like): Builder
    {
        foreach ($columns as $index => $column) {
            $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
            $query->{$method}("LOWER({$column}) LIKE ? ESCAPE '!'", [$like]);
        }

        return $query;
    }

    private function likePattern(string $query): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($query));

        return '%'.$escaped.'%';
    }

    /** @return array<string, mixed> */
    private function item(
        string $type,
        string $title,
        ForumTopic|ForumReply|TripRoute|Meetup|ClubCar $model,
        string $url,
        \DateTimeInterface $when,
    ): array {
        return [
            'type' => $type,
            'type_label' => self::TYPES[$type],
            'title' => $title,
            'author' => $model->authorShortName(),
            'url' => $url,
            'when' => $when->toIso8601String(),
        ];
    }
}
