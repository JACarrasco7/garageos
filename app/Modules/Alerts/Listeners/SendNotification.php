<?php

namespace App\Modules\Alerts\Listeners;

use App\Modules\Alerts\Events\AlertTriggered;
use App\Modules\Alerts\Jobs\SendAlertJob;
use App\Modules\Alerts\Jobs\SendPushJob;
use App\Modules\Alerts\Models\Notification;

class SendNotification
{
    public function handle(AlertTriggered $event): void
    {
        $rule = $event->rule;
        $user = $rule->vehicle->garage->user;
        $inApp = $user->alert_in_app ?? true;
        $email = $user->alert_by_email ?? true;

        if (in_array($rule->type, ['itv', 'seguro'], true) && ! $user->wantsEmail($rule->type)) {
            $email = false;
        }

        if (! $inApp && ! $email) {
            return;
        }

        $notification = Notification::create([
            'user_id' => $user->id,
            'vehicle_id' => $rule->vehicle_id,
            'type' => $rule->type,
            'title' => $rule->title(),
            'body' => $rule->message(),
            'channel' => $inApp ? 'in_app' : 'email',
            'data' => ['rule_id' => $rule->id, 'target' => $rule->target(), 'stage' => $event->stage],
        ]);

        if ($email) {
            SendAlertJob::dispatch($notification);
        }

        if ($inApp && $user->fcm_token) {
            SendPushJob::dispatch($user, $rule);
        }
    }
}
