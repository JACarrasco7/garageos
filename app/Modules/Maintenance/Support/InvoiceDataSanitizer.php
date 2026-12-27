<?php

namespace App\Modules\Maintenance\Support;

use App\Modules\Maintenance\Models\MaintenanceEntry;
use DateTimeImmutable;
use Illuminate\Support\Str;

class InvoiceDataSanitizer
{
    public const MAX_KM = 9999999;

    public const MAX_COST = 99999999;

    public const MAX_TEXT = 150;

    /**
     * @param  array<string, mixed>  $raw
     * @return array{service_date: ?string, km_at_service: ?int, cost: ?float, type: ?string, title: ?string, workshop_name: ?string}
     */
    public function sanitize(array $raw): array
    {
        return [
            'service_date' => $this->date($raw['service_date'] ?? null),
            'km_at_service' => $this->positiveInt($raw['km_at_service'] ?? null),
            'cost' => $this->cost($raw['cost'] ?? null),
            'type' => $this->type($raw['type'] ?? null),
            'title' => $this->text($raw['title'] ?? null),
            'workshop_name' => $this->text($raw['workshop_name'] ?? null),
        ];
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value || $value > now()->toDateString()) {
            return null;
        }

        return $value;
    }

    private function positiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            $int = $value;
        } elseif (is_string($value) && preg_match('/^\d+$/', trim($value))) {
            $int = (int) trim($value);
        } elseif (is_float($value) && is_finite($value) && floor($value) === $value) {
            $int = (int) $value;
        } else {
            return null;
        }

        return $int > 0 && $int <= self::MAX_KM ? $int : null;
    }

    private function cost(mixed $value): ?float
    {
        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        if (! is_int($value) && ! is_float($value) && ! is_string($value)) {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        $cost = (float) $value;

        if (! is_finite($cost) || $cost <= 0 || $cost > self::MAX_COST) {
            return null;
        }

        return round($cost, 2);
    }

    private function type(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $type = mb_strtolower(trim($value));

        return in_array($type, MaintenanceEntry::TYPES, true) ? $type : null;
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            return null;
        }

        $text = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? $value);

        return $text === '' ? null : Str::limit($text, self::MAX_TEXT, '');
    }
}
