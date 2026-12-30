<?php

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Maintenance\Models\VehicleIssue;

class IssueTopicDraftAction
{
    /**
     * Borrador de tema a partir de una avería del usuario. Lanza 404 si la avería no es suya.
     *
     * @return array<string, mixed>|null
     */
    public function execute(User $user, ?int $issueId): ?array
    {
        if (! $issueId) {
            return null;
        }

        $issue = VehicleIssue::with('vehicle.specs')
            ->whereKey($issueId)
            ->whereHas('vehicle.garage', fn ($query) => $query->where('user_id', $user->id))
            ->firstOrFail();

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
}
