<?php

namespace App\Modules\Vehicle\Actions;

use App\Enums\FuelType;
use App\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ImportVehiclesFromCsvAction
{
    private const COLUMNS = [
        'plate' => 'plate', 'matricula' => 'plate',
        'brand' => 'brand', 'marca' => 'brand',
        'model' => 'model', 'modelo' => 'model',
        'year' => 'year', 'ano' => 'year',
        'fuel_type' => 'fuel_type', 'combustible' => 'fuel_type',
        'current_km' => 'current_km', 'km' => 'current_km', 'kilometros' => 'current_km',
    ];

    public function __construct(private RegisterVehicleAction $register) {}

    /**
     * @return array{imported: int, skipped: int}
     */
    public function execute(User $user, string $path): array
    {
        $garageIds = $user->garages()->pluck('id');
        $plates = Vehicle::whereIn('garage_id', $garageIds)->pluck('plate')->map($this->normalizePlate(...))->all();
        $limit = $user->getVehicleLimit();
        $total = count($plates);
        $result = ['imported' => 0, 'skipped' => 0];

        foreach ($this->rows($path) as $row) {
            $data = $this->clean($row);

            if (! $this->isValid($data) || in_array($data['plate'], $plates, true) || ($limit !== null && $total >= $limit)) {
                $result['skipped']++;

                continue;
            }

            $this->register->execute([...$data, 'garage_id' => $user->defaultGarage()->id]);
            $plates[] = $data['plate'];
            $total++;
            $result['imported']++;
        }

        return $result;
    }

    private function rows(string $path): iterable
    {
        $content = file_get_contents($path);
        $content = mb_check_encoding($content, 'UTF-8') ? $content : mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        $content = Str::chopStart($content, "\xEF\xBB\xBF");
        $firstLine = strtok($content, "\n") ?: '';
        $separator = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $headings = array_map(
            fn ($heading) => self::COLUMNS[Str::of((string) $heading)->trim()->ascii()->lower()->toString()] ?? null,
            fgetcsv($handle, null, $separator, '"', '') ?: [],
        );

        while (($values = fgetcsv($handle, null, $separator, '"', '')) !== false) {
            if ($values === [null]) {
                continue;
            }

            $row = [];

            foreach ($headings as $index => $column) {
                if ($column !== null) {
                    $row[$column] = trim((string) ($values[$index] ?? ''));
                }
            }

            yield $row;
        }

        fclose($handle);
    }

    private function clean(array $row): array
    {
        return [
            'plate' => $this->normalizePlate($row['plate'] ?? ''),
            'brand' => $row['brand'] ?? '',
            'model' => $row['model'] ?? '',
            'year' => $row['year'] ?? '',
            'fuel_type' => Str::of(($row['fuel_type'] ?? '') ?: FuelType::Gasoline->value)->ascii()->lower()->toString(),
            'current_km' => str_replace(['.', ' '], '', $row['current_km'] ?? '') ?: '0',
        ];
    }

    private function isValid(array $data): bool
    {
        return Validator::make($data, [
            'plate' => ['required', 'string', 'max:10'],
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'fuel_type' => [Rule::enum(FuelType::class)->except(FuelType::Other)],
            'current_km' => ['integer', 'min:0', 'max:9999999'],
        ])->passes();
    }

    private function normalizePlate(string $plate): string
    {
        return Str::upper(str_replace([' ', '-'], '', $plate));
    }
}
