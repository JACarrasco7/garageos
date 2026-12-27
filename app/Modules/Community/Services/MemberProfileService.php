<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\ClubCar;
use App\Modules\Community\Models\ForumReply;
use App\Modules\Community\Models\ForumTopic;
use App\Modules\Trips\Models\TripRoute;
use App\Modules\Vehicle\Models\VehiclePhoto;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Lo que un aficionado ensena en su perfil: coches del club, rutas publicas y lo que aporta al foro.
 * Nunca lee matriculas, kilometros, gastos, correo, contacto ni quedadas.
 */
class MemberProfileService
{
    private const CARS_PER_PAGE = 12;

    private const ROUTES_PER_PAGE = 12;

    private const TOPICS_PER_PAGE = 20;

    private const SOLUTIONS_PER_PAGE = 20;

    /**
     * @return array{
     *     cars: LengthAwarePaginator,
     *     routes: LengthAwarePaginator,
     *     topics: LengthAwarePaginator,
     *     solutions: LengthAwarePaginator,
     *     categories: array<string, string>
     * }
     */
    public function build(User $user): array
    {
        return [
            'cars' => $this->cars($user),
            'routes' => $this->routes($user),
            'topics' => $this->topics($user),
            'solutions' => $this->solutions($user),
            'categories' => ForumTopic::CATEGORIES,
        ];
    }

    private function cars(User $user): LengthAwarePaginator
    {
        return ClubCar::visible()
            ->where('user_id', $user->id)
            ->with(['vehicle:id,brand,model,year', 'vehicle.photos'])
            ->withCount('likes')
            ->latest()
            ->latest('id')
            ->paginate(self::CARS_PER_PAGE, ['*'], 'coches')
            ->withQueryString()
            ->through(function (ClubCar $car) {
                $photo = $car->vehicle->photos->first(fn (VehiclePhoto $photo) => ! $photo->isPrivate());

                return [
                    'id' => $car->id,
                    'name' => $car->name(),
                    'year' => $car->vehicle->year,
                    'photo' => $photo?->url,
                    'likes' => $car->likes_count,
                ];
            });
    }

    private function routes(User $user): LengthAwarePaginator
    {
        return TripRoute::visible()
            ->where('user_id', $user->id)
            ->withCount('recommendations')
            ->latest()
            ->latest('id')
            ->paginate(self::ROUTES_PER_PAGE, ['*'], 'rutas')
            ->withQueryString()
            ->through(fn (TripRoute $route) => [
                'id' => $route->id,
                'title' => $route->title,
                'region' => $route->region,
                'distance_km' => $route->distance_km,
                'recommendations' => $route->recommendations_count,
            ]);
    }

    private function topics(User $user): LengthAwarePaginator
    {
        return ForumTopic::visible()
            ->where('user_id', $user->id)
            ->with('author:id,name')
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->paginate(self::TOPICS_PER_PAGE, ['*'], 'temas')
            ->withQueryString()
            ->through(fn (ForumTopic $topic) => $topic->summaryData());
    }

    private function solutions(User $user): LengthAwarePaginator
    {
        return ForumReply::query()
            ->where('user_id', $user->id)
            ->whereNull('forum_replies.hidden_at')
            ->whereHas('topic', fn ($query) => $query
                ->whereNull('forum_topics.hidden_at')
                ->whereColumn('forum_topics.solution_reply_id', 'forum_replies.id'))
            ->with('topic:id,slug,title')
            ->latest('forum_replies.created_at')
            ->latest('forum_replies.id')
            ->paginate(self::SOLUTIONS_PER_PAGE, ['*'], 'soluciones')
            ->withQueryString()
            ->through(fn (ForumReply $reply) => [
                'id' => $reply->id,
                'body' => $reply->body,
                'created_at' => $reply->created_at->toIso8601String(),
                'topic' => [
                    'id' => $reply->topic->id,
                    'slug' => $reply->topic->slug,
                    'title' => $reply->topic->title,
                ],
            ]);
    }
}
