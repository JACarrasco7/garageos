<?php

namespace App\Modules\Vehicle\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Ritmo de kilómetros al mes y fecha aproximada de llegada a una cifra.
 */
class KmForecast
{
    private const MIN_DAYS = 30;

    private const RECENT_MONTHS = 12;

    private const DAYS_PER_MONTH = 365 / 12;

    /**
     * @param  Collection<int, array{date: string, km: int}>  $readings
     */
    private function __construct(
        private readonly Collection $readings,
        private readonly CarbonImmutable $today,
    ) {}

    public static function fromTimeline(KmTimeline $timeline, ?CarbonInterface $today = null): self
    {
        return self::fromReadings($timeline->readings, $today);
    }

    /**
     * @param  Collection<int, array{date: string, km: int, consistent?: bool}>  $readings
     */
    public static function fromReadings(Collection $readings, ?CarbonInterface $today = null): self
    {
        $today = CarbonImmutable::instance($today ?? CarbonImmutable::today())->startOfDay();
        $since = $today->subMonthsNoOverflow(self::RECENT_MONTHS)->toDateString();

        $reliable = $readings
            ->filter(fn (array $reading) => ($reading['consistent'] ?? true) && $reading['km'] > 0)
            ->sortBy([['date', 'asc'], ['km', 'asc']])
            ->values();

        $recent = $reliable->where('date', '>=', $since)->values();
        $chosen = self::spansMinDays($recent) ? $recent : $reliable;

        return new self($chosen, $today);
    }

    public function kmPerMonth(): ?int
    {
        $pace = $this->pace();

        return $pace === null ? null : (int) round($pace * self::DAYS_PER_MONTH);
    }

    public function arrivalFor(int $targetKm, int $currentKm): ?CarbonInterface
    {
        $pace = $this->pace();

        if ($pace === null || $pace <= 0 || $targetKm <= $currentKm) {
            return null;
        }

        return $this->today->addDays((int) ceil(($targetKm - $currentKm) / $pace));
    }

    /**
     * Km recorridos al día entre la primera y la última lectura fiables.
     */
    private function pace(): ?float
    {
        $readings = $this->readings;

        if (! self::spansMinDays($readings)) {
            return null;
        }

        $previousKm = $readings->first()['km'];

        foreach ($readings as $reading) {
            if ($reading['km'] < $previousKm) {
                return null;
            }

            $previousKm = $reading['km'];
        }

        $first = $readings->first();
        $last = $readings->last();
        $days = CarbonImmutable::parse($first['date'])->diffInDays(CarbonImmutable::parse($last['date']));

        return ($last['km'] - $first['km']) / $days;
    }

    private static function spansMinDays(Collection $readings): bool
    {
        if ($readings->count() < 2) {
            return false;
        }

        $first = CarbonImmutable::parse($readings->first()['date']);
        $last = CarbonImmutable::parse($readings->last()['date']);

        return $first->diffInDays($last) >= self::MIN_DAYS;
    }
}
