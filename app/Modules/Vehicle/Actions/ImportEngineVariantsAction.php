<?php

namespace App\Modules\Vehicle\Actions;

use App\Enums\FuelType;
use App\Modules\Vehicle\Models\EngineVariant;
use App\Modules\Vehicle\Services\CarDataService;
use App\Modules\Vehicle\Support\VehicleNameKey;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ImportEngineVariantsAction
{
    private const REQUIRED_COLUMNS = ['brand', 'model', 'fuel_type', 'power_kw', 'year_from', 'source'];

    /** @var array<string, array<string, int>> */
    private array $existing = [];

    private bool $hasYearCountsColumn = false;

    public function __construct(private CarDataService $carData) {}

    /**
     * @return array{created: int, updated: int, skipped: list<array{line: int, reason: string}>}
     */
    public function execute(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new InvalidArgumentException("No se puede abrir el fichero: {$path}");
        }

        $this->existing = [];
        $result = ['created' => 0, 'updated' => 0, 'skipped' => []];

        try {
            [$headings, $separator] = $this->headings($handle);
            $this->hasYearCountsColumn = in_array('year_counts', $headings, true);
            $line = 1;

            while (($values = fgetcsv($handle, null, $separator, '"', '')) !== false) {
                $line++;

                if ($values === [null]) {
                    continue;
                }

                $raw = [];

                foreach ($headings as $index => $column) {
                    $raw[$column] = trim((string) ($values[$index] ?? ''));
                }

                if (! mb_check_encoding(implode('', $raw), 'UTF-8')) {
                    $result['skipped'][] = ['line' => $line, 'reason' => 'El texto no está en UTF-8'];

                    continue;
                }

                $data = $this->clean($raw);
                $errors = $this->validate($data);

                if ($errors !== []) {
                    $result['skipped'][] = ['line' => $line, 'reason' => 'Datos no válidos: '.implode(', ', $errors)];

                    continue;
                }

                $this->save($data, $result);
            }
        } finally {
            fclose($handle);
        }

        return $result;
    }

    /**
     * @param  resource  $handle
     * @return array{0: list<string>, 1: string}
     */
    private function headings($handle): array
    {
        $firstLine = fgets($handle);

        if ($firstLine === false) {
            throw new InvalidArgumentException('El fichero está vacío.');
        }

        $firstLine = Str::chopStart($firstLine, "\xEF\xBB\xBF");

        if (! mb_check_encoding($firstLine, 'UTF-8')) {
            throw new InvalidArgumentException('El fichero debe estar en UTF-8.');
        }

        $separator = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $columns = array_map(
            fn ($heading) => Str::of((string) $heading)->trim()->ascii()->lower()->value(),
            str_getcsv(rtrim($firstLine, "\r\n"), $separator, '"', '') ?: [],
        );

        $missing = array_diff(self::REQUIRED_COLUMNS, $columns);

        if ($missing !== []) {
            throw new InvalidArgumentException('Faltan columnas en la cabecera: '.implode(', ', $missing));
        }

        return [$columns, $separator];
    }

    /**
     * @return array<string, string|int|null>
     */
    private function clean(array $row): array
    {
        $engineCc = str_replace([' ', '.'], '', $row['engine_cc'] ?? '');
        $registrations = str_replace([' ', '.'], '', $row['registrations'] ?? '');
        $co2 = trim((string) ($row['co2'] ?? ''));
        $yearTo = trim((string) ($row['year_to'] ?? ''));
        $powerKw = trim((string) ($row['power_kw'] ?? ''));

        if (str_contains($powerKw, ',') && ! str_contains($powerKw, '.')) {
            $powerKw = str_replace(',', '.', $powerKw);
        }

        return [
            'brand' => trim((string) ($row['brand'] ?? '')),
            'model' => trim((string) ($row['model'] ?? '')),
            'commercial_name' => $this->nullable($row['commercial_name'] ?? ''),
            'fuel_type' => Str::of((string) ($row['fuel_type'] ?? ''))->ascii()->lower()->trim()->value(),
            'engine_cc' => $engineCc === '' ? null : $engineCc,
            'power_kw' => $powerKw,
            'co2' => $co2 === '' ? null : $co2,
            'year_from' => trim((string) ($row['year_from'] ?? '')),
            'year_to' => $yearTo === '' ? null : $yearTo,
            'source' => Str::of((string) ($row['source'] ?? ''))->ascii()->lower()->trim()->value(),
            'source_ref' => $this->nullable($row['source_ref'] ?? ''),
            'registrations' => $registrations === '' ? '0' : $registrations,
            'year_counts' => $this->nullable($row['year_counts'] ?? ''),
        ];
    }

    /**
     * @return list<string>
     */
    private function validate(array $data): array
    {
        $isElectric = $data['fuel_type'] === FuelType::Electric->value;

        $validator = Validator::make($data, [
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'commercial_name' => ['nullable', 'string', 'max:100'],
            'fuel_type' => ['required', Rule::enum(FuelType::class)->except(FuelType::Other)],
            'engine_cc' => [$isElectric ? 'prohibited' : 'required', 'nullable', 'integer', 'min:1', 'max:20000'],
            'power_kw' => ['required', 'numeric', 'min:1', 'max:2000'],
            'co2' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'year_from' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'year_to' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1), 'gte:year_from'],
            'source' => ['required', Rule::in(EngineVariant::SOURCES)],
            'source_ref' => ['nullable', 'string', 'max:255'],
            'registrations' => ['required', 'integer', 'min:0', 'max:99999999'],
            'year_counts' => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                try {
                    $this->parseYearCounts(is_string($value) ? $value : null);
                } catch (InvalidArgumentException $e) {
                    $fail($e->getMessage());
                }
            }],
        ]);

        return array_keys($validator->errors()->toArray());
    }

    private function save(array $data, array &$result): void
    {
        $attributes = [
            'brand' => $this->carData->normalizeBrandName($data['brand']),
            'model' => $data['model'],
            'commercial_name' => $data['commercial_name'],
            'fuel_type' => $data['fuel_type'],
            'engine_cc' => $data['engine_cc'] === null ? null : (int) $data['engine_cc'],
            'power_kw' => round((float) $data['power_kw'], 2),
            'co2' => $data['co2'] === null ? null : (int) $data['co2'],
            'year_from' => (int) $data['year_from'],
            'year_to' => $data['year_to'] === null ? null : (int) $data['year_to'],
            'source' => $data['source'],
            'source_ref' => $data['source_ref'],
            'registrations' => (int) $data['registrations'],
        ];

        if ($this->hasYearCountsColumn) {
            $attributes['year_counts'] = $this->parseYearCounts($data['year_counts']);
        }

        $brandKey = VehicleNameKey::of($attributes['brand']);
        $key = $this->key($attributes);
        $this->existing[$brandKey] ??= $this->loadExisting($attributes['brand']);

        if (isset($this->existing[$brandKey][$key])) {
            EngineVariant::query()->findOrFail($this->existing[$brandKey][$key])->update($attributes);
            $result['updated']++;

            return;
        }

        $variant = EngineVariant::query()->create($attributes);
        $this->existing[$brandKey][$key] = $variant->id;
        $result['created']++;
    }

    /**
     * @return array<string, int>
     */
    private function loadExisting(string $brand): array
    {
        return EngineVariant::query()
            ->where('brand', $brand)
            ->get(['id', 'brand', 'model', 'commercial_name', 'fuel_type', 'engine_cc', 'power_kw', 'source'])
            ->mapWithKeys(fn (EngineVariant $variant) => [$this->key([
                'brand' => $variant->brand,
                'model' => $variant->model,
                'commercial_name' => $variant->commercial_name,
                'fuel_type' => $variant->fuel_type->value,
                'engine_cc' => $variant->engine_cc,
                'power_kw' => $variant->power_kw,
                'source' => $variant->source,
            ]) => $variant->id])
            ->all();
    }

    private function key(array $attributes): string
    {
        return implode('|', [
            VehicleNameKey::of($attributes['brand']),
            VehicleNameKey::of($attributes['model']),
            $attributes['fuel_type'],
            $attributes['engine_cc'] === null ? 'null' : (string) $attributes['engine_cc'],
            number_format((float) $attributes['power_kw'], 2, '.', ''),
            VehicleNameKey::of($attributes['commercial_name']),
            $attributes['source'],
        ]);
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * "2006:34;2007:12" → [2006 => 34, 2007 => 12].
     *
     * @return array<int, int>|null
     */
    private function parseYearCounts(?string $raw): ?array
    {
        $raw = trim((string) $raw);

        if ($raw === '') {
            return null;
        }

        $counts = [];

        foreach (explode(';', $raw) as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            if (preg_match('/^(\d{4}):(\d+)$/', $part, $matches) !== 1) {
                throw new InvalidArgumentException('year_counts debe ir como 2006:34;2007:12.');
            }

            $year = (int) $matches[1];
            $count = (int) $matches[2];

            if ($year < 1900 || $year > now()->year + 1 || $count > 99999999) {
                throw new InvalidArgumentException('year_counts tiene un año o un número de matriculaciones fuera de rango.');
            }

            $counts[$year] = ($counts[$year] ?? 0) + $count;
        }

        return $counts === [] ? null : $counts;
    }
}
