<?php

namespace App\Modules\Trips\Support;

use App\Modules\Trips\Models\Meetup;
use Illuminate\Support\Str;

class IcsExporter
{
    public const TIMEZONE = 'Europe/Madrid';

    private const TIMEZONE_BLOCK = [
        'BEGIN:VTIMEZONE',
        'TZID:Europe/Madrid',
        'X-LIC-LOCATION:Europe/Madrid',
        'BEGIN:DAYLIGHT',
        'TZOFFSETFROM:+0100',
        'TZOFFSETTO:+0200',
        'TZNAME:CEST',
        'DTSTART:19700329T020000',
        'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU',
        'END:DAYLIGHT',
        'BEGIN:STANDARD',
        'TZOFFSETFROM:+0200',
        'TZOFFSETTO:+0100',
        'TZNAME:CET',
        'DTSTART:19701025T030000',
        'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU',
        'END:STANDARD',
        'END:VTIMEZONE',
    ];

    public static function forMeetup(Meetup $meetup): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//GarageOS//Quedadas//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            ...self::TIMEZONE_BLOCK,
            'BEGIN:VEVENT',
            'UID:meetup-'.$meetup->id.'@garageos',
            'DTSTAMP:'.now('UTC')->format('Ymd\THis\Z'),
            'DTSTART;TZID='.self::TIMEZONE.':'.$meetup->starts_at->format('Ymd\THis'),
            'SUMMARY:'.self::escape($meetup->title),
            'LOCATION:'.self::escape($meetup->place.', '.$meetup->city),
            'URL:'.route('trips.meetups.show', $meetup),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }

    public static function filename(Meetup $meetup): string
    {
        $slug = Str::slug($meetup->title);

        return ($slug !== '' ? $slug : 'quedada').'.ics';
    }

    /** @return list<string> */
    public static function timezoneBlock(): array
    {
        return self::TIMEZONE_BLOCK;
    }

    private static function escape(string $value): string
    {
        return str_replace(
            ['\\', "\r\n", "\n", "\r", ';', ','],
            ['\\\\', '\n', '\n', '\n', '\;', '\,'],
            $value,
        );
    }
}
