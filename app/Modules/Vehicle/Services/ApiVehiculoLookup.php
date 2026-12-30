<?php

namespace App\Modules\Vehicle\Services;

use App\Modules\Vehicle\Exceptions\VehicleLookupException;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\VehicleNameKey;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ApiVehiculoLookup implements VehicleDataLookup
{
    private const CACHE_PREFIX = 'apivehiculo:lookup:v1:';

    private const QUOTA_PREFIX = 'apivehiculo:quota:';

    private const HIT_TTL = 30 * 24 * 60 * 60;

    private const NOT_FOUND_TTL = 24 * 60 * 60;

    private const QUOTA_TTL = 24 * 60 * 60;

    private const DEFAULT_TIMEOUT = 30;

    private const DEFAULT_DAILY_LIMIT_PER_USER = 5;

    private const DEFAULT_DAILY_LIMIT = 30;

    private const MESSAGE_UNAVAILABLE = 'No hemos podido consultar los datos del coche. Rellena los datos a mano o inténtalo más tarde.';

    public function __construct(private CarDataService $carData) {}

    /**
     * @return array<string, mixed>|null
     */
    public function lookup(?string $plate, ?string $vin): ?array
    {
        $identifier = $this->identifier($plate, $vin);

        if ($identifier === null || blank($this->apiKey())) {
            return null;
        }

        $cacheKey = self::CACHE_PREFIX.$identifier['type'].':'.$identifier['value'];
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && array_key_exists('found', $cached)) {
            return $cached['found'] ? ($cached['data'] ?? []) : null;
        }

        $quota = $this->quotaKeys();
        $this->ensureQuota($quota);

        $url = rtrim((string) config('services.vehicle_lookup.apivehiculo.base_url', 'https://api.apivehiculo.com/v1'), '/')
            .'/vehicles/lookup';
        $query = $identifier['type'] === 'plate'
            ? ['plate' => $identifier['value'], 'country' => 'ES']
            : ['vin' => $identifier['value']];
        $timeout = (int) config('services.vehicle_lookup.apivehiculo.timeout', self::DEFAULT_TIMEOUT);

        try {
            $response = Http::withToken($this->apiKey())
                ->acceptJson()
                ->timeout($timeout)
                ->get($url, $query);
        } catch (ConnectionException $exception) {
            Log::warning('La consulta a ApiVehiculo ha fallado por tiempo de espera.', [
                'error' => $exception::class,
            ]);

            throw new VehicleLookupException(self::MESSAGE_UNAVAILABLE);
        }

        $status = $response->status();

        if ($status === 404) {
            Cache::put($cacheKey, ['found' => false], self::NOT_FOUND_TTL);

            return null;
        }

        if ($status === 401) {
            Log::warning('La consulta a ApiVehiculo ha sido rechazada.', ['status' => $status]);

            throw new VehicleLookupException('El servicio de datos de vehículos no está disponible ahora mismo. Rellena los datos a mano.');
        }

        if ($status === 429) {
            throw new VehicleLookupException('El servicio de datos de vehículos no tiene consultas disponibles ahora mismo. Rellena los datos a mano o inténtalo más tarde.', 429);
        }

        if ($status !== 200) {
            Log::warning('La consulta a ApiVehiculo ha fallado.', ['status' => $status]);

            throw new VehicleLookupException(self::MESSAGE_UNAVAILABLE);
        }

        $this->consumeQuota($quota);

        $payload = $response->json();
        $data = is_array($payload) && is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $mapped = $this->map($data);

        Cache::put($cacheKey, ['found' => true, 'data' => $mapped], self::HIT_TTL);

        return $mapped;
    }

    /**
     * @return array{type: string, value: string}|null
     */
    private function identifier(?string $plate, ?string $vin): ?array
    {
        $normalizedPlate = $plate !== null ? Vehicle::normalizePlate($plate) : '';

        if ($normalizedPlate !== '') {
            return ['type' => 'plate', 'value' => $normalizedPlate];
        }

        $normalizedVin = strtoupper(trim((string) $vin));

        return $normalizedVin !== '' ? ['type' => 'vin', 'value' => $normalizedVin] : null;
    }

    private function apiKey(): string
    {
        return trim((string) config('services.vehicle_lookup.apivehiculo.api_key', ''));
    }

    /**
     * @param  array{user: string|null, global: string}  $quota
     */
    private function ensureQuota(array $quota): void
    {
        if ($quota['user'] !== null) {
            $perUser = (int) config('services.vehicle_lookup.apivehiculo.daily_limit_per_user', self::DEFAULT_DAILY_LIMIT_PER_USER);

            if ((int) Cache::get($quota['user'], 0) >= $perUser) {
                throw new VehicleLookupException('Has agotado tus consultas de datos de hoy. Puedes rellenar los datos a mano.', 429);
            }
        }

        $daily = (int) config('services.vehicle_lookup.apivehiculo.daily_limit', self::DEFAULT_DAILY_LIMIT);

        if ((int) Cache::get($quota['global'], 0) >= $daily) {
            throw new VehicleLookupException('Hoy se han agotado las consultas de datos de vehículos. Puedes rellenar los datos a mano.', 429);
        }
    }

    /**
     * @return array{user: string|null, global: string}
     */
    private function quotaKeys(): array
    {
        $day = now()->toDateString();
        $userId = Auth::id();

        return [
            'user' => $userId !== null ? self::QUOTA_PREFIX."user:{$userId}:{$day}" : null,
            'global' => self::QUOTA_PREFIX."global:{$day}",
        ];
    }

    /**
     * @param  array{user: string|null, global: string}  $quota
     */
    private function consumeQuota(array $quota): void
    {
        foreach (array_filter([$quota['user'], $quota['global']]) as $key) {
            Cache::add($key, 0, self::QUOTA_TTL);
            Cache::increment($key);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function map(array $data): array
    {
        $mapped = [];

        $brand = $this->text($data['brand'] ?? null);
        $normalizedBrand = null;

        if ($brand !== '') {
            $normalizedBrand = $this->carData->normalizeBrandName($brand);
            $mapped['brand'] = $normalizedBrand;
        }

        $model = $this->text($data['model'] ?? null);

        if ($model !== '') {
            $mapped['model'] = $normalizedBrand !== null
                ? $this->normalizeModelName($normalizedBrand, $model)
                : $model;
        }

        $registrationDate = $this->registrationDate($data['firstRegistrationDate'] ?? null);

        if ($registrationDate !== null) {
            $mapped['registration_date'] = $registrationDate;
            $mapped['year'] = (int) substr($registrationDate, 0, 4);
        }

        $fuel = $this->mapFuel($data['fuelType'] ?? null);

        if ($fuel !== null) {
            $mapped['fuel_type'] = $fuel;
        }

        $numbers = [
            'power_hp' => 'powerHP',
            'engine_cc' => 'displacementCcm',
            'emissions_co2' => 'co2',
        ];

        foreach ($numbers as $target => $source) {
            $value = $this->number($data[$source] ?? null);

            if ($value !== null) {
                $mapped[$target] = $value;
            }
        }

        $transmission = $this->mapTransmission($data['gearboxType'] ?? null);

        if ($transmission !== null) {
            $mapped['transmission'] = $transmission;
        }

        return $mapped;
    }

    private function normalizeModelName(string $brand, string $model): string
    {
        $key = VehicleNameKey::of($model);

        foreach ($this->carData->getModels($brand) as $known) {
            $name = (string) ($known['name'] ?? '');

            if ($name !== '' && VehicleNameKey::of($name) === $key) {
                return $name;
            }
        }

        return $model;
    }

    private function mapFuel(mixed $value): ?string
    {
        $fuel = $this->key($value);

        if ($fuel === '') {
            return null;
        }

        if (str_contains($fuel, 'lpg') || str_contains($fuel, 'glp') || str_contains($fuel, 'gpl') || str_contains($fuel, 'autogas')) {
            return 'glp';
        }

        $electric = str_contains($fuel, 'electric');
        $gas = str_contains($fuel, 'gasoline') || str_contains($fuel, 'gasolina') || str_contains($fuel, 'petrol') || str_contains($fuel, 'nafta');
        $diesel = str_contains($fuel, 'diesel') || str_contains($fuel, 'gasoil') || str_contains($fuel, 'gasoleo');
        $hybrid = str_contains($fuel, 'hybrid') || str_contains($fuel, 'hibrid') || str_contains($fuel, 'phev') || str_contains($fuel, 'mhev') || str_contains($fuel, 'plug') || str_contains($fuel, 'enchufable');

        if ($hybrid || ($electric && ($gas || $diesel))) {
            return 'hibrido';
        }

        if ($electric) {
            return 'electrico';
        }

        if (str_contains($fuel, '+') || preg_match('/\b(and|y)\b/', $fuel) === 1) {
            return 'otro';
        }

        if ($gas) {
            return 'gasolina';
        }

        if ($diesel) {
            return 'diesel';
        }

        return 'otro';
    }

    private function mapTransmission(mixed $value): ?string
    {
        return match ($this->key($value)) {
            'manual' => 'manual',
            'automatic', 'sequential', 'automated manual' => 'automatico',
            'cvt' => 'cvt',
            default => null,
        };
    }

    private function registrationDate(mixed $value): ?string
    {
        $date = $this->text($value);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches) !== 1) {
            return null;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]) ? $date : null;
    }

    private function number(mixed $value): ?int
    {
        if (is_int($value) || is_float($value)) {
            return $value >= 0 ? (int) round($value) : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $number = trim($value);

        if ($number === '' || ! is_numeric($number) || (float) $number < 0) {
            return null;
        }

        return (int) round((float) $number);
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function key(mixed $value): string
    {
        return Str::of($this->text($value))->ascii()->lower()->squish()->value();
    }
}
