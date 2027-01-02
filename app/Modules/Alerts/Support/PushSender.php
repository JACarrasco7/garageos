<?php

namespace App\Modules\Alerts\Support;

use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Models\PushDelivery;
use App\Modules\Alerts\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Manda un aviso a todos los dispositivos apuntados del usuario y borra los que ya no existen.
 * Un fallo en un dispositivo no impide el envío a los demás ni rompe nada.
 */
final class PushSender
{
    private const GONE = [404, 410];

    public function __construct(private WebPush $webPush) {}

    public function enabled(): bool
    {
        return filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key'));
    }

    /** @return array{sent: int, gone: int} */
    public function send(Notification $notification): array
    {
        if (! $this->enabled()) {
            return ['sent' => 0, 'gone' => 0];
        }

        $text = PushText::for($notification);

        if ($text === null) {
            return ['sent' => 0, 'gone' => 0];
        }

        $subscriptions = PushSubscription::query()->forUser($notification->user_id)->get();

        if ($subscriptions->isEmpty()) {
            return ['sent' => 0, 'gone' => 0];
        }

        $sent = 0;
        $gone = 0;

        foreach ($subscriptions as $subscription) {
            try {
                $result = $this->webPush->send($subscription, $text['title'], $text['body'], $text['url']);
            } catch (Throwable $e) {
                Log::warning('No se ha podido enviar un aviso al móvil', ['subscription_id' => $subscription->id, 'error' => $e->getMessage()]);

                continue;
            }

            if ($result['ok']) {
                $sent++;
                $subscription->forceFill(['last_used_at' => now()])->save();
                PushDelivery::updateOrCreate(
                    ['notification_id' => $notification->id, 'push_subscription_id' => $subscription->id],
                    ['sent_at' => now()],
                );

                continue;
            }

            if (in_array($result['status'], self::GONE, true)) {
                $subscription->delete();
                $gone++;

                continue;
            }

            Log::warning('El servicio de push ha rechazado el envío', [
                'subscription_id' => $subscription->id,
                'status' => $result['status'],
                'error' => $result['error'],
            ]);
        }

        if ($sent > 0) {
            $notification->forceFill(['push_sent_at' => now()])->save();
        }

        return ['sent' => $sent, 'gone' => $gone];
    }
}
