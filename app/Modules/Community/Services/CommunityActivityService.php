<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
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
    public function feed(User $viewer): array
    {
        $recent = collect()
            ->concat($this->topics($viewer))
            ->concat($this->replies($viewer))
            ->concat($this->routes($viewer))
            ->concat($this->meetups($viewer))
            ->concat($this->cars($viewer))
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
    private function topics(User $viewer): Collection
    {
        return $this->visibleAuthors(
            ForumTopic::visible()
                ->select(['id', 'user_id', 'slug', 'title', 'brand', 'created_at'])
                ->with('author:id,name'),
            $viewer,
        )
            ->latest('created_at')
            ->latest('id')
            ->limit(self::PER_SOURCE)
            ->get()
            ->map(fn (ForumTopic $topic) => $this->item(
                'topic',
                $topic->title,
                $topic,
                route('community.show', $topic->slug),
                $topic->created_at,
                $topic->brand,
            ));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function replies(User $viewer): Collection
    {
        return $this->visibleAuthors(
            ForumReply::query()
                ->select(['id', 'topic_id', 'user_id', 'created_at'])
                ->whereNull('forum_replies.hidden_at')
                ->whereHas('topic', fn (Builder $query) => $query->whereNull('forum_topics.hidden_at'))
                ->with(['author:id,name', 'topic:id,slug,title,brand']),
            $viewer,
        )
            ->latest('forum_replies.created_at')
            ->latest('forum_replies.id')
            ->limit(self::PER_SOURCE)
            ->get()
            ->filter(fn (ForumReply $reply) => $reply->topic !== null)
            ->map(fn (ForumReply $reply) => $this->item(
                'reply',
                $reply->topic->title,
                $reply,
                route('community.show', $reply->topic->slug),
                $reply->created_at,
                $reply->topic->brand,
            ));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function routes(User $viewer): Collection
    {
        return $this->visibleAuthors(
            TripRoute::visible()
                ->select(['id', 'user_id', 'title', 'created_at'])
                ->with('author:id,name'),
            $viewer,
        )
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

    /** @return Collection<int, array<string, mixed>> */
    private function meetups(User $viewer): Collection
    {
        return $this->visibleAuthors(
            Meetup::visible()
                ->select(['id', 'user_id', 'title', 'starts_at', 'created_at'])
                ->whereNull('cancelled_at')
                ->where('starts_at', '>=', now())
                ->with('author:id,name'),
            $viewer,
        )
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

    /** @return Collection<int, array<string, mixed>> */
    private function cars(User $viewer): Collection
    {
        return $this->visibleAuthors(
            ClubCar::visible()
                ->select(['id', 'vehicle_id', 'user_id', 'created_at'])
                ->with(['author:id,name', 'vehicle:id,brand,model']),
            $viewer,
        )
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
            $result[] = [
                'type' => $item['type'],
                'type_label' => $item['type_label'],
                'title' => $item['title'],
                'author' => $item['author'],
                'url' => $item['url'],
                'when' => $item['when'],
            ];
        }

        return $result;
    }
}
