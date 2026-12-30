<?php

namespace App\Modules\Community\Actions;

use App\Modules\Community\Models\ForumTopic;

class IssueSolutionOfferAction
{
    /**
     * Cuando la avería enlazada sigue abierta y ya hay solución, al autor se le ofrece
     * guardarla como trabajo en el coche. A los demás no se les enseña nada de la avería.
     *
     * @return array<string, mixed>|null
     */
    public function execute(ForumTopic $topic, ?int $userId): ?array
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
}
