<?php

namespace App\Console\Commands;

use App\Modules\Trips\Services\MeetupReminderNotifier;
use Illuminate\Console\Command;

class SendMeetupRemindersCommand extends Command
{
    protected $signature = 'meetups:remind';

    protected $description = 'Crea un aviso en la app a los apuntados a las quedadas de mañana';

    public function handle(MeetupReminderNotifier $notifier): int
    {
        $created = $notifier->notifyTomorrow();

        $this->info("Avisos creados: {$created}");

        return self::SUCCESS;
    }
}
