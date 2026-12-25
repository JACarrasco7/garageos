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

        $notification = Notification::create([
            'user_id' => $user->id,
            'vehicle_id' => $rule->vehicle_id,
            'type' => $rule->type,
            'title' => $rule->title(),
            'body' => $rule->message(),
            'channel' => 'in_app',
            'data' => ['rule_id' => $rule->id, 'target' => $rule->target(), 'stage' => $event->stage],
        ]);

        SendAlertJob::dispatch($notification);

        if ($user->fcm_token) {
            SendPushJob::dispatch($user, $rule);
        }
    }
}
