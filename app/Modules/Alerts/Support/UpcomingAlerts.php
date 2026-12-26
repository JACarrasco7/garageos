<?php

namespace App\Modules\Alerts\Support;

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use Illuminate\Support\Collection;

/**
 * Todo lo que está por venir en los coches del usuario, falte mucho o poco.
 */
class UpcomingAlerts
{
    public static function for(User $user): Collection
    {
        return self::rules($user)->map(fn (AlertRule $rule) => [
            'id' => $rule->id,
            'vehicle_id' => $rule->vehicle_id,
            'title' => $rule->title(),
            'date' => $rule->trigger_date?->toDateString(),
            'km' => $rule->trigger_km,
            'km_left' => $rule->trigger_km ? $rule->trigger_km - $rule->vehicle->current_km : null,
            'stage' => $rule->stage(),
        ]);
    }

    /**
     * Las fechas en formato iCalendar, para el calendario del móvil o de Google.
     */
    public static function calendar(User $user): string
    {
        $events = self::rules($user)->whereNotNull('trigger_date')->flatMap(fn (AlertRule $rule) => [
            'BEGIN:VEVENT',
            "UID:aviso-{$rule->id}@".parse_url((string) config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART;VALUE=DATE:'.$rule->trigger_date->format('Ymd'),
            'DTEND;VALUE=DATE:'.$rule->trigger_date->copy()->addDay()->format('Ymd'),
            'SUMMARY:'.self::escape($rule->title()),
            'URL:'.route('vehicles.show', $rule->vehicle_id),
            'BEGIN:VALARM',
            'ACTION:DISPLAY',
            'DESCRIPTION:'.self::escape($rule->title()),
            'TRIGGER:-P7D',
            'END:VALARM',
            'END:VEVENT',
        ]);

        return collect(['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//GarageOS//Avisos//ES', ...$events, 'END:VCALENDAR'])
            ->map(self::fold(...))
            ->implode("\r\n")."\r\n";
    }

    /**
     * Por fecha; los que solo van por kilómetros, detrás.
     *
     * @return Collection<int, AlertRule>
     */
    private static function rules(User $user): Collection
    {
        return $user->alertRules()->with('vehicle')->active()->configured()->get()
            ->filter(fn (AlertRule $rule) => $rule->vehicle->is_active)
            ->sortBy(fn (AlertRule $rule) => $rule->stage() === AlertRule::STAGE_OVERDUE ? '' : ($rule->trigger_date?->toDateString() ?? '9999'))
            ->values();
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\\;', '\\,', '\\n', '\\n'], $text);
    }

    /** El formato pide líneas de 75 bytes como mucho, sin partir una letra con tilde. */
    private static function fold(string $line): string
    {
        $folded = '';

        while (strlen($line) > 73) {
            $piece = mb_strcut($line, 0, 73);
            $folded .= $piece."\r\n ";
            $line = substr($line, strlen($piece));
        }

        return $folded.$line;
    }
}
