<?php

namespace App\Modules\Maintenance\Actions;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use App\Modules\Maintenance\Models\Workshop;
use App\Modules\Maintenance\Models\WorkshopClaim;
use App\Modules\Maintenance\Models\WorkshopQuote;
use App\Modules\Maintenance\Models\WorkshopReview;
use App\Modules\Maintenance\Support\WorkshopMatching;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Une fichas de taller duplicadas en la que tiene dueño o más datos, moviendo
 * opiniones, trabajos, presupuestos y reclamaciones.
 */
class MergeDuplicateWorkshopsAction
{
    private const PROFILE_FIELDS = [
        'address', 'city', 'province', 'lat', 'lng', 'phone', 'email', 'website',
        'opening_hours', 'description', 'logo', 'services', 'brands',
    ];

    /**
     * @return array{merges: list<array{keep: Workshop, remove: list<Workshop>, reviews: int, entries: int, quotes: int, claims: int}>, applied: bool}
     */
    public function execute(bool $apply = false): array
    {
        $workshops = Workshop::query()
            ->withCount(['reviews', 'maintenanceEntries', 'quotes', 'claims'])
            ->orderBy('id')
            ->get();

        $merges = [];

        foreach ($this->duplicateGroups($workshops) as $group) {
            $keep = $this->keeper($group);
            $remove = $group->reject(fn (Workshop $workshop) => $workshop->id === $keep->id)->values();
            $removedIds = $remove->pluck('id')->all();

            [$movedClaims] = $this->claimsToMove($keep, $removedIds);

            $merges[] = [
                'keep' => $keep,
                'remove' => $remove->all(),
                'reviews' => WorkshopReview::whereIn('workshop_id', $removedIds)->count(),
                'entries' => MaintenanceEntry::whereIn('workshop_id', $removedIds)->count(),
                'quotes' => WorkshopQuote::whereIn('workshop_id', $removedIds)->count(),
                'claims' => count($movedClaims),
            ];
        }

        if ($apply && $merges !== []) {
            DB::transaction(function () use ($merges) {
                foreach ($merges as $merge) {
                    $this->merge($merge['keep'], $merge['remove']);
                }
            });
        }

        return ['merges' => $merges, 'applied' => $apply];
    }

    /**
     * @param  list<Workshop>  $remove
     */
    private function merge(Workshop $keep, array $remove): void
    {
        $removedIds = array_map(fn (Workshop $workshop) => $workshop->id, $remove);
        [$movedClaims, $collapsedClaims] = $this->claimsToMove($keep, $removedIds);

        WorkshopReview::whereIn('workshop_id', $removedIds)->update(['workshop_id' => $keep->id]);
        MaintenanceEntry::whereIn('workshop_id', $removedIds)->update(['workshop_id' => $keep->id]);
        WorkshopQuote::whereIn('workshop_id', $removedIds)->update(['workshop_id' => $keep->id]);
        WorkshopClaim::whereIn('id', $movedClaims)->update(['workshop_id' => $keep->id]);
        WorkshopClaim::whereIn('id', $collapsedClaims)->delete();

        foreach ($remove as $workshop) {
            $workshop->delete();
        }
    }

    /**
     * Reclamaciones que se mueven y reclamaciones pendientes repetidas que se descartan.
     *
     * @param  list<int>  $removedIds
     * @return array{0: list<int>, 1: list<int>}
     */
    private function claimsToMove(Workshop $keep, array $removedIds): array
    {
        $pendingUsers = WorkshopClaim::query()
            ->where('workshop_id', $keep->id)
            ->where('status', WorkshopClaim::STATUS_PENDING)
            ->pluck('user_id')
            ->all();

        $move = [];
        $collapse = [];

        $claims = WorkshopClaim::query()
            ->whereIn('workshop_id', $removedIds)
            ->orderBy('id')
            ->get(['id', 'user_id', 'status']);

        foreach ($claims as $claim) {
            if ($claim->status === WorkshopClaim::STATUS_PENDING) {
                if (in_array($claim->user_id, $pendingUsers, true)) {
                    $collapse[] = $claim->id;

                    continue;
                }

                $pendingUsers[] = $claim->user_id;
            }

            $move[] = $claim->id;
        }

        return [$move, $collapse];
    }

    /**
     * @param  Collection<int, Workshop>  $group
     */
    private function keeper(Collection $group): Workshop
    {
        return $group
            ->sort(fn (Workshop $a, Workshop $b) => [$this->score($b), $a->id] <=> [$this->score($a), $b->id])
            ->first();
    }

    private function score(Workshop $workshop): int
    {
        $filled = collect(self::PROFILE_FIELDS)
            ->filter(fn (string $field) => filled($workshop->getAttribute($field)))
            ->count();

        return ($workshop->user_id !== null ? 1000 : 0)
            + $filled
            + (int) $workshop->reviews_count
            + (int) $workshop->maintenance_entries_count
            + (int) $workshop->quotes_count
            + (int) $workshop->claims_count;
    }

    /**
     * @param  Collection<int, Workshop>  $workshops
     * @return Collection<int, Collection<int, Workshop>>
     */
    private function duplicateGroups(Collection $workshops): Collection
    {
        $buckets = $workshops->groupBy(
            fn (Workshop $workshop) => WorkshopMatching::normalizedName((string) $workshop->name),
        );
        $groups = collect();

        foreach ($buckets as $bucket) {
            $items = $bucket->values();
            $count = $items->count();

            if ($count < 2) {
                continue;
            }

            $parent = range(0, $count - 1);
            $find = function (int $index) use (&$parent, &$find): int {
                return $parent[$index] === $index ? $index : ($parent[$index] = $find($parent[$index]));
            };

            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if (WorkshopMatching::isSame(
                        $items[$i]->only(['name', 'phone', 'lat', 'lng']),
                        $items[$j]->only(['name', 'phone', 'lat', 'lng']),
                    )) {
                        $parent[$find($j)] = $find($i);
                    }
                }
            }

            $byRoot = [];

            foreach ($items as $index => $workshop) {
                $byRoot[$find($index)][] = $workshop;
            }

            foreach ($byRoot as $members) {
                if (count($members) > 1) {
                    $groups->push(collect($members));
                }
            }
        }

        return $groups;
    }
}
