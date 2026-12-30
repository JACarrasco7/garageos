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
    private const CACHE_PREFIX = 'apivehiculo:lookup:v2:';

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

        $powerHp = $this->positiveInt($data['powerHP'] ?? null, 3000);

        if ($powerHp !== null) {
            $mapped['power_hp'] = $powerHp;
        }

        $engineCc = $this->positiveInt($data['displacementCcm'] ?? null, 20000);

        if ($engineCc !== null) {
            $mapped['engine_cc'] = $engineCc;
        }

        $co2 = $this->int($data['co2'] ?? null);

        if ($co2 !== null) {
            $mapped['emissions_co2'] = $co2;
        }

        $transmission = $this->mapTransmission($data['gearboxType'] ?? null)
            ?? $this->mapTransmission($data['transmissionType'] ?? null);

        if ($transmission !== null) {
            $mapped['transmission'] = $transmission;
        }

        $variant = $this->text($data['version'] ?? null);

        if ($variant === '') {
            $variant = $this->text($data['variant'] ?? null);
        }

        if ($variant !== '') {
            $mapped['technical_variant'] = $variant;
        }

        $engineCode = $this->text($data['engineCode'] ?? null);

        if ($engineCode !== '') {
            $mapped['engine_code'] = $engineCode;
        }

        $cylinders = $this->positiveInt($data['cylinders'] ?? null, 16);

        if ($cylinders !== null) {
            $mapped['cylinders'] = $cylinders;
        }

        $fiscalPower = $this->decimal($data['fiscalPower'] ?? null);

        if ($fiscalPower !== null && $fiscalPower > 0 && $fiscalPower <= 100) {
            $mapped['fiscal_power'] = round($fiscalPower, 2);
        }

        $kerbWeight = $this->positiveInt($data['weight'] ?? null, 50000);

        if ($kerbWeight !== null) {
            $mapped['kerb_weight'] = $kerbWeight;
        }

        $grossWeight = $this->positiveInt($data['grossVehicleWeight'] ?? null, 50000);

        if ($grossWeight !== null) {
            $mapped['gross_weight'] = $grossWeight;
        }

        $tires = $this->tireSizes($data['tires'] ?? null);

        if ($tires !== null) {
            $mapped['tire_size_standard'] = $tires;
        }

        $doors = $this->positiveInt($data['doorCount'] ?? null, 6);

        if ($doors !== null) {
            $mapped['doors'] = $doors;
        }

        $seats = $this->positiveInt($data['passengerCount'] ?? null, 100);

        if ($seats !== null) {
            $mapped['seats'] = $seats;
        }

        return $mapped;
    }

    private function normalizeModelName(string $brand, string $model): string
    {
        $models = $this->carData->getModels($brand);

        foreach ($this->modelCandidates($model) as $candidate) {
            $key = VehicleNameKey::of($candidate);

            foreach ($models as $known) {
                $name = (string) ($known['name'] ?? '');

                if ($name !== '' && VehicleNameKey::of($name) === $key) {
                    return $name;
                }
            }
        }

        return $model;
    }

    /**
     * El modelo con la cilindrada al final quitada ("GOLF 1.9" → "GOLF").
     * Los nombres que llevan números (Serie 1, 208, A3, Mazda 3, 500) se quedan como están.
     *
     * @return array<int, string>
     */
    private function modelCandidates(string $model): array
    {
        $candidates = [$model];
        $current = $model;
        $suffix = '(?:\s+(?:TDI|TFSI|TSI|CDI|DCI|HDI|GTI|GTD|GTE|VTI|MPI))?';

        while (preg_match('/^(.+?)\s+\d{1,2}[.,]\d{1,2}'.$suffix.'$/i', $current, $matches) === 1) {
            $current = trim($matches[1]);
            $candidates[] = $current;
        }

        return $candidates;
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

    private function int(mixed $value): ?int
    {
        $number = $this->decimal($value);

        return $number === null ? null : (int) round($number);
    }

    private function positiveInt(mixed $value, int $max): ?int
    {
        $number = $this->int($value);

        return $number !== null && $number > 0 && $number <= $max ? $number : null;
    }

    /**
     * Acepta números y textos como "1896 CM3" o "12,89".
     */
    private function decimal(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) && $value >= 0 ? (float) $value : null;
        }

        if (! is_string($value)) {
            return null;
        }

        if (preg_match('/^(\d{1,3}(?:[.,]\d{3})+|\d+)(?:[.,](\d+))?/', trim($value), $matches) !== 1) {
            return null;
        }

        $integer = str_replace(['.', ','], '', $matches[1]);
        $fraction = $matches[2] ?? '';
        $number = (float) ($fraction === '' ? $integer : "{$integer}.{$fraction}");

        return is_finite($number) && $number >= 0 ? $number : null;
    }

    private function tireSizes(mixed $value): ?string
    {
        $items = is_array($value) ? $value : [$value];
        $sizes = [];

        foreach ($items as $item) {
            $size = $this->text($item);

            if ($size !== '') {
                $sizes[] = $size;
            }
        }

        $joined = implode(' / ', array_unique($sizes));

        return $joined === '' ? null : Str::limit($joined, 120, '');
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
