<?php

namespace App\Modules\Trips\Services;

use App\Modules\Alerts\Models\Notification;
use App\Modules\Trips\Models\Meetup;
use Carbon\CarbonImmutable;

/**
 * Avisa dentro de la app, el día antes, a quienes van a una quedada.
 */
class MeetupReminderNotifier
{
    private const TYPE = 'comunidad';

    private const TITLE = 'Mañana hay quedada';

    private const TIMEZONE = 'Europe/Madrid';

    private const CHUNK = 200;

    public function notifyTomorrow(): int
    {
        $tomorrow = CarbonImmutable::now(self::TIMEZONE)->startOfDay()->addDay();
        $dayAfter = $tomorrow->addDay();
        $created = 0;

        Meetup::query()
            ->visible()
            ->whereNull('cancelled_at')
            ->where('starts_at', '>=', $tomorrow)
            ->where('starts_at', '<', $dayAfter)
            ->with('attendees:id')
            ->chunkById(self::CHUNK, function ($meetups) use (&$created): void {
                foreach ($meetups as $meetup) {
                    $created += $this->notify($meetup);
                }
            });

        return $created;
    }

    private function notify(Meetup $meetup): int
    {
        $date = $meetup->starts_at->toDateString();
        $userIds = $meetup->attendees->pluck('id')->push($meetup->user_id)->unique()->values();
        $created = 0;

        foreach ($userIds as $userId) {
            if ($this->alreadyReminded((int) $userId, $meetup->id, $date)) {
                continue;
            }

            Notification::create([
                'user_id' => $userId,
                'type' => self::TYPE,
                'title' => self::TITLE,
                'body' => $meetup->title,
                'channel' => 'in_app',
                'data' => [
                    'url' => route('trips.meetups.show', $meetup, false),
                    'meetup_id' => $meetup->id,
                    'meetup_date' => $date,
                ],
            ]);
            $created++;
        }

        return $created;
    }

    private function alreadyReminded(int $userId, int $meetupId, string $date): bool
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->where('type', self::TYPE)
            ->where('data->meetup_id', $meetupId)
            ->where('data->meetup_date', $date)
            ->exists();
    }
}
