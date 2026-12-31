<?php

namespace App\Modules\Alerts\Support;

use App\Models\User;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Trips\Models\Meetup;
use App\Modules\Trips\Support\IcsExporter;
use Illuminate\Support\Collection;

/**
 * Todo lo que está por venir en los coches y las quedadas del usuario, falte mucho o poco.
 */
class UpcomingAlerts
{
    private const MEETUP_DAYS = 30;

    private const MEETUP_TITLE_PREFIX = 'Quedada · ';

    public static function for(User $user): Collection
    {
        $rules = self::rules($user)->map(fn (AlertRule $rule) => [
            'key' => 'rule-'.$rule->id,
            'id' => $rule->id,
            'vehicle_id' => $rule->vehicle_id,
            'title' => $rule->title(),
            'date' => $rule->trigger_date?->toDateString(),
            'km' => $rule->trigger_km,
            'km_left' => $rule->trigger_km ? $rule->trigger_km - $rule->vehicle->current_km : null,
            'stage' => $rule->stage(),
            'url' => route('vehicles.show', $rule->vehicle_id).'#alerts',
        ]);

        $meetups = self::upcomingMeetups($user)->map(fn (Meetup $meetup) => [
            'key' => 'meetup-'.$meetup->id,
            'id' => $meetup->id,
            'vehicle_id' => null,
            'title' => self::MEETUP_TITLE_PREFIX.$meetup->title,
            'date' => $meetup->starts_at->toDateString(),
            'km' => null,
            'km_left' => null,
            'stage' => null,
            'url' => route('trips.meetups.show', $meetup, false),
        ]);

        return $rules->concat($meetups)
            ->sortBy(fn (array $item) => $item['stage'] === AlertRule::STAGE_OVERDUE ? '' : ($item['date'] ?? '9999'))
            ->values();
    }

    /**
     * Las fechas en formato iCalendar, para el calendario del móvil o de Google.
     */
    public static function calendar(User $user): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        $events = self::rules($user)->whereNotNull('trigger_date')->flatMap(fn (AlertRule $rule) => [
            'BEGIN:VEVENT',
            "UID:aviso-{$rule->id}@{$host}",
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

        $meetups = self::upcomingMeetups($user);
        $meetupEvents = $meetups->flatMap(fn (Meetup $meetup) => [
            'BEGIN:VEVENT',
            "UID:quedada-{$meetup->id}@{$host}",
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART;TZID='.IcsExporter::TIMEZONE.':'.$meetup->starts_at->format('Ymd\THis'),
            'SUMMARY:'.self::escape(self::MEETUP_TITLE_PREFIX.$meetup->title),
            'LOCATION:'.self::escape($meetup->place.', '.$meetup->city),
            'URL:'.route('trips.meetups.show', $meetup),
            'END:VEVENT',
        ]);

        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//GarageOS//Avisos//ES'];
        if ($meetups->isNotEmpty()) {
            $lines = [...$lines, ...IcsExporter::timezoneBlock()];
        }

        return collect([...$lines, ...$events, ...$meetupEvents, 'END:VCALENDAR'])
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
        return $user->alertRules()->with(['vehicle.latestItvInspection'])->active()->configured()->get()
            ->filter(fn (AlertRule $rule) => $rule->vehicle->is_active)
            ->sortBy(fn (AlertRule $rule) => $rule->stage() === AlertRule::STAGE_OVERDUE ? '' : ($rule->trigger_date?->toDateString() ?? '9999'))
            ->values();
    }

    /**
     * @return Collection<int, Meetup>
     */
    private static function upcomingMeetups(User $user): Collection
    {
        $now = now();

        return Meetup::query()
            ->visible()
            ->whereNull('cancelled_at')
            ->whereHas('attendees', fn ($query) => $query->where('users.id', $user->id))
            ->where('starts_at', '>=', $now)
            ->where('starts_at', '<=', $now->copy()->addDays(self::MEETUP_DAYS))
            ->orderBy('starts_at')
            ->get();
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
