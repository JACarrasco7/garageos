<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Community\Models\ForumTopic;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Str;

class IssueJobDraft
{
    /**
     * Rellena el trabajo con la avería abierta y la respuesta que la solucionó en el foro.
     */
    public static function forVehicle(Vehicle $vehicle, ?int $issueId): ?array
    {
        if (! $issueId) {
            return null;
        }

        $issue = $vehicle->issues()->whereNull('closed_at')->find($issueId);

        if (! $issue) {
            return null;
        }

        $solution = ForumTopic::visible()
            ->where('vehicle_issue_id', $issue->id)
            ->whereNotNull('solution_reply_id')
            ->with('solutionReply')
            ->first()
            ?->solutionReply;

        if ($solution?->hidden_at !== null) {
            $solution = null;
        }

        return [
            'type' => 'otro',
            'issue_id' => $issue->id,
            'title' => $issue->title,
            'km_at_service' => $issue->km,
            'description' => Str::limit((string) ($solution?->body ?? $issue->description), 5000, ''),
        ];
    }
}
