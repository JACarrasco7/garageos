<?php

namespace App\Modules\Vehicle\Support;

use App\Modules\Expenses\Models\VehicleExpense;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Une todas las lecturas de kilómetros del coche y detecta las que no cuadran.
 */
class KmTimeline
{
    private const MIN_DAYS_FOR_AVERAGE = 60;

    /**
     * @param  Collection<int, array{id: ?int, date: string, km: int, source: string, label: string, created_by: ?int, consistent: bool}>  $readings
     */
    private function __construct(public readonly Collection $readings) {}

    public static function for(Vehicle $vehicle): self
    {
        $manual = $vehicle->kmHistory()->get()->map(fn ($reading) => [
            'id' => $reading->id,
            'date' => $reading->recorded_at->toDateString(),
            'km' => $reading->km,
            'source' => 'manual',
            'label' => $reading->notes ?: 'Lectura del cuentakilómetros',
            'created_by' => $reading->created_by,
        ]);

        $services = $vehicle->maintenanceEntries()->with('document')->get()->map(fn ($entry) => [
            'id' => null,
            'date' => $entry->service_date->toDateString(),
            'km' => $entry->km_at_service,
            'source' => $entry->hasInvoice() ? 'factura' : 'mantenimiento',
            'label' => $entry->title,
            'created_by' => $entry->created_by,
        ]);

        $expenses = $vehicle->expenses()->whereNotNull('km')->get()->map(fn (VehicleExpense $expense) => [
            'id' => null,
            'date' => $expense->spent_at->toDateString(),
            'km' => $expense->km,
            'source' => 'gasto',
            'label' => $expense->notes ?: 'Gasto',
            'created_by' => null,
        ]);

        $sorted = $manual->concat($services)->concat($expenses)
            ->filter(fn (array $reading) => $reading['km'] > 0)
            ->sortBy([['date', 'asc'], ['km', 'asc']])
            ->values();

        $good = self::longestRisingRun($sorted->pluck('km')->all());

        return new self($sorted->map(fn (array $reading, int $index) => [...$reading, 'consistent' => isset($good[$index])]));
    }

    public function isConsistent(): bool
    {
        return $this->readings->every('consistent', true);
    }

    public function latestKm(): ?int
    {
        return $this->consistent()->last()['km'] ?? null;
    }

    /**
     * @return array{id: ?int, date: string, km: int, source: string, label: string, created_by: ?int, consistent: bool}|null
     */
    public function latestReading(): ?array
    {
        return $this->consistent()->last();
    }

    public function perYear(): ?int
    {
        $first = $this->consistent()->first();
        $last = $this->consistent()->last();

        if (! $first) {
            return null;
        }

        $days = now()->parse($first['date'])->diffInDays($last['date']);

        return $days >= self::MIN_DAYS_FOR_AVERAGE ? (int) round(($last['km'] - $first['km']) / $days * 365) : null;
    }

    /**
     * Entre qué kilómetros tiene que estar una lectura de esa fecha para cuadrar con las demás.
     *
     * @return array{min: ?int, max: ?int}
     */
    public function boundsAt(CarbonInterface $date): array
    {
        $day = $date->toDateString();

        return [
            'min' => $this->consistent()->where('date', '<', $day)->max('km'),
            'max' => $this->consistent()->where('date', '>', $day)->min('km'),
        ];
    }

    /**
     * Si la lectura no cuadra con otra de antes o de después de esa fecha.
     */
    public function errorFor(CarbonInterface $date, int $km): ?string
    {
        $bounds = $this->boundsAt($date);
        $format = fn (int $value) => number_format($value, 0, ',', '.');

        if ($bounds['min'] !== null && $km < $bounds['min']) {
            return "Antes de esa fecha ya tenía {$format($bounds['min'])} km.";
        }

        return $this->higherReadingAfterErrorFor($date, $km);
    }

    /**
     * Si después de esa fecha ya hay una lectura con menos kilómetros que la nueva.
     */
    public function higherReadingAfterErrorFor(CarbonInterface $date, int $km): ?string
    {
        $max = $this->boundsAt($date)['max'];

        if ($max !== null && $km > $max) {
            return 'Después de esa fecha tenía '.number_format($max, 0, ',', '.').' km.';
        }

        return null;
    }

    /**
     * La lectura más alta apuntada en esa fecha o antes, si supera a la nueva.
     */
    public function higherReadingUpTo(CarbonInterface $date, int $km): ?int
    {
        $day = $date->toDateString();

        $higher = $this->consistent()
            ->filter(fn (array $reading) => $reading['date'] <= $day && $reading['km'] > $km)
            ->max('km');

        return $higher !== null ? (int) $higher : null;
    }

    public function hasHigherReadingAfter(string $date, int $km): bool
    {
        return $this->consistent()->contains(fn (array $reading) => $reading['date'] > $date && $reading['km'] > $km);
    }

    public function toArray(): array
    {
        return [
            'readings' => $this->readings->all(),
            'consistent' => $this->isConsistent(),
            'per_year' => $this->perYear(),
        ];
    }

    private function consistent(): Collection
    {
        return $this->readings->where('consistent', true)->values();
    }

    /**
     * La serie creciente más larga: un solo dato mal escrito no estropea a todos los demás.
     *
     * @param  array<int, int>  $values
     * @return array<int, true>
     */
    private static function longestRisingRun(array $values): array
    {
        $length = $previous = [];
        $best = null;

        foreach ($values as $i => $value) {
            $length[$i] = 1;
            $previous[$i] = null;

            for ($j = 0; $j < $i; $j++) {
                if ($values[$j] <= $value && $length[$i] < $length[$j] + 1) {
                    $length[$i] = $length[$j] + 1;
                    $previous[$i] = $j;
                }
            }

            if ($best === null || $length[$i] > $length[$best]) {
                $best = $i;
            }
        }

        $kept = [];

        for ($i = $best; $i !== null; $i = $previous[$i]) {
            $kept[$i] = true;
        }

        return $kept;
    }
}
