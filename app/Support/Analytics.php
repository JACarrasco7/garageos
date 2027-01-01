<?php

namespace App\Support;

use App\Models\DailyEvent;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Medición propia sin cookies, sin IP y sin datos personales: solo un contador por día y evento.
 */
final class Analytics
{
    public const HOME_VISIT = 'home_visit';

    public const REGISTER = 'register';

    public const EMAIL_VERIFIED = 'email_verified';

    public const FIRST_VEHICLE = 'first_vehicle';

    public const FIRST_ENTRY = 'first_entry';

    public const SHARE_LINK_CREATED = 'share_link_created';

    public const SHARE_LINK_OPENED = 'share_link_opened';

    public const TOPIC_PUBLISHED = 'topic_published';

    public const LABELS = [
        self::HOME_VISIT => 'Visitas a la portada',
        self::REGISTER => 'Registros',
        self::EMAIL_VERIFIED => 'Correos verificados',
        self::FIRST_VEHICLE => 'Primer coche',
        self::FIRST_ENTRY => 'Primer trabajo',
        self::SHARE_LINK_CREATED => 'Enlaces compartidos creados',
        self::SHARE_LINK_OPENED => 'Enlaces compartidos abiertos',
        self::TOPIC_PUBLISHED => 'Temas publicados',
    ];

    public const VEHICLE_CHANNELS = [
        'formulario' => 'Formulario',
        'matricula' => 'Por matrícula',
        'importacion' => 'Importación CSV',
        'traspaso' => 'Traspaso',
    ];

    private const BOT_PATTERN = '/bot|crawler|spider|slurp|bingpreview|facebookexternalhit|facebookcatalog|whatsapp|telegrambot|discordbot|slackbot|slack-imgproxy|twitterbot|linkedinbot|skypeuripreview|vkshare|embedly|quora link preview|outbrain|pinterest|google-inspectiontool|adsbot-google|mediapartners-google|feedfetcher-google|apis-google|curl|wget|python-requests|headless|semrush|ahrefs|mj12|petalbot|applebot|googlebot|bingbot|yandex|duckduckbot|baiduspider/i';

    public static function record(string $event, string $channel = '', ?Request $request = null): void
    {
        try {
            $request ??= request();

            if (self::shouldIgnore($request)) {
                return;
            }

            $now = now();
            $key = ['day' => $now->toDateString(), 'event' => $event, 'channel' => $channel];

            if (DB::table('daily_events')->where($key)->increment('total') > 0) {
                return;
            }

            try {
                DB::table('daily_events')->insert([...$key, 'total' => 1, 'created_at' => $now, 'updated_at' => $now]);
            } catch (QueryException) {
                DB::table('daily_events')->where($key)->increment('total');
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function shouldIgnore(?Request $request): bool
    {
        if (self::isBot($request)) {
            return true;
        }

        $user = $request?->user();

        return $user !== null && ($user->isAdmin() || $user->isSuperAdmin());
    }

    public static function isBot(?Request $request): bool
    {
        $agent = (string) $request?->userAgent();

        return $agent !== '' && preg_match(self::BOT_PATTERN, $agent) === 1;
    }

    /**
     * Totales por semana (de lunes a domingo) de los eventos del embudo.
     *
     * @return array<int, array{week: string, start: string, end: string, label: string, events: array<string, int>, channels: array<string, int>}>
     */
    public static function weeklyFunnel(int $weeks = 8): array
    {
        $firstWeek = now()->startOfWeek()->subWeeks($weeks - 1);
        $rows = DailyEvent::query()
            ->where('day', '>=', $firstWeek->toDateString())
            ->get(['day', 'event', 'channel', 'total']);

        return collect(range(0, $weeks - 1))
            ->map(function (int $offset) use ($firstWeek, $rows) {
                $start = $firstWeek->copy()->addWeeks($offset);
                $end = $start->copy()->endOfWeek();
                $inWeek = $rows->filter(fn (DailyEvent $row) => $row->day->betweenIncluded($start, $end));

                return [
                    'week' => $start->format('o-\WW'),
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'label' => $start->format('d/m').' – '.$end->format('d/m'),
                    'events' => collect(array_keys(self::LABELS))
                        ->mapWithKeys(fn (string $event) => [
                            $event => (int) $inWeek->where('event', $event)->sum('total'),
                        ])
                        ->all(),
                    'channels' => $inWeek->where('event', self::FIRST_VEHICLE)
                        ->groupBy('channel')
                        ->map(fn (Collection $group) => (int) $group->sum('total'))
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }
}
