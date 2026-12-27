<?php

use App\Models\User;
use App\Modules\Identity\Models\Garage;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\KmForecast;
use App\Modules\Vehicle\Support\KmTimeline;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

function kmReadings(array $rows): Collection
{
    return collect($rows)->map(fn (array $row) => ['date' => $row[0], 'km' => $row[1]]);
}

test('sin datos no estima', function () {
    $forecast = KmForecast::fromReadings(collect(), CarbonImmutable::parse('2026-06-15'));

    expect($forecast->kmPerMonth())->toBeNull()
        ->and($forecast->arrivalFor(60000, 50000))->toBeNull();
});

test('con una sola lectura no estima', function () {
    $forecast = KmForecast::fromReadings(kmReadings([['2026-01-15', 50000]]), CarbonImmutable::parse('2026-06-15'));

    expect($forecast->kmPerMonth())->toBeNull();
});

test('con lecturas separadas menos de 30 días no estima', function () {
    $forecast = KmForecast::fromReadings(kmReadings([
        ['2026-05-20', 50000],
        ['2026-06-15', 50800],
    ]), CarbonImmutable::parse('2026-06-15'));

    expect($forecast->kmPerMonth())->toBeNull();
});

test('con km que bajan no estima', function () {
    $forecast = KmForecast::fromReadings(kmReadings([
        ['2025-06-15', 50000],
        ['2026-06-15', 45000],
    ]), CarbonImmutable::parse('2026-06-15'));

    expect($forecast->kmPerMonth())->toBeNull()
        ->and($forecast->arrivalFor(50000, 45000))->toBeNull();
});

test('con el coche parado el ritmo es cero y no da fecha de llegada', function () {
    $forecast = KmForecast::fromReadings(kmReadings([
        ['2025-06-15', 50000],
        ['2026-06-15', 50000],
    ]), CarbonImmutable::parse('2026-06-15'));

    expect($forecast->kmPerMonth())->toBe(0)
        ->and($forecast->arrivalFor(60000, 50000))->toBeNull();
});

test('con dos lecturas normales calcula km al mes y la fecha de llegada', function () {
    $forecast = KmForecast::fromReadings(kmReadings([
        ['2025-06-15', 40000],
        ['2026-06-15', 50000],
    ]), CarbonImmutable::parse('2026-06-15'));

    expect($forecast->kmPerMonth())->toBe(833)
        ->and($forecast->arrivalFor(80000, 50000)->toDateString())->toBe('2029-06-14')
        ->and($forecast->arrivalFor(50000, 50000))->toBeNull();
});

test('solo cuenta los últimos 12 meses si hay lecturas suficientes', function () {
    $forecast = KmForecast::fromReadings(kmReadings([
        ['2020-01-01', 5000],
        ['2021-01-01', 9000],
        ['2025-06-15', 50000],
        ['2026-06-15', 62000],
    ]), CarbonImmutable::parse('2026-06-15'));

    expect($forecast->kmPerMonth())->toBe(1000)
        ->and($forecast->arrivalFor(74000, 62000)->toDateString())->toBe('2027-06-15');
});

test('descarta las lecturas marcadas como incoherentes', function () {
    $forecast = KmForecast::fromReadings(collect([
        ['date' => '2025-06-15', 'km' => 40000, 'consistent' => true],
        ['date' => '2025-12-15', 'km' => 900000, 'consistent' => false],
        ['date' => '2026-06-15', 'km' => 50000, 'consistent' => true],
    ]), CarbonImmutable::parse('2026-06-15'));

    expect($forecast->kmPerMonth())->toBe(833);
});

test('con las lecturas de KmTimeline usa solo las fiables', function () {
    $this->travelTo('2026-06-15');

    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->for(Garage::factory()->for($user))->create(['current_km' => 50000]);
    $vehicle->kmHistory()->delete();
    $vehicle->kmHistory()->create(['km' => 40000, 'recorded_at' => '2025-06-15', 'source' => 'manual']);
    $vehicle->kmHistory()->create(['km' => 30000, 'recorded_at' => '2025-12-15', 'source' => 'manual']);
    $vehicle->kmHistory()->create(['km' => 50000, 'recorded_at' => '2026-06-15', 'source' => 'manual']);

    $forecast = KmForecast::fromTimeline(KmTimeline::for($vehicle));

    expect($forecast->kmPerMonth())->toBe(833);
});
