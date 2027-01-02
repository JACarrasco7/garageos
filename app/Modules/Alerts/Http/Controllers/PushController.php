<?php

namespace App\Modules\Alerts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Alerts\Http\Requests\SubscribePushRequest;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Models\PushSubscription;
use App\Modules\Alerts\Support\PushSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PushController extends Controller
{
    /** Guarda (o actualiza) el dispositivo que acaba de dar permiso a los avisos. */
    public function store(SubscribePushRequest $request): JsonResponse
    {
        $data = $request->validated();

        PushSubscription::updateOrCreate(
            ['endpoint' => $data['endpoint']],
            [
                'user_id' => $request->user()->id,
                'p256dh' => $data['keys']['p256dh'] ?? null,
                'auth' => $data['keys']['auth'] ?? null,
                'content_encoding' => $data['content_encoding'] ?? null,
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ],
        );

        return response()->json(['ok' => true]);
    }

    /** Quita el dispositivo al apagar el interruptor o al cerrar sesión en el navegador. */
    public function destroy(Request $request): JsonResponse
    {
        $endpoint = (string) $request->input('endpoint');

        if ($endpoint !== '') {
            PushSubscription::query()
                ->forUser($request->user()->id)
                ->where('endpoint', $endpoint)
                ->delete();
        }

        return response()->json(['ok' => true]);
    }

    /** «Enviar prueba»: un aviso a los dispositivos de este usuario. */
    public function test(Request $request, PushSender $sender): RedirectResponse
    {
        $user = $request->user();

        if (! $sender->enabled() || ! $user->pushSubscriptions()->exists()) {
            return back()->with('error', 'Este dispositivo no está activado para avisos.');
        }

        // Se manda ahora mismo y no por la cola: el efecto lo ve el usuario al instante.
        $notification = Notification::withoutEvents(fn () => Notification::create([
            'user_id' => $user->id,
            'type' => 'prueba',
            'title' => 'Aviso de prueba',
            'body' => 'Los avisos de GarageOS ya te llegan al móvil.',
            'channel' => 'in_app',
            'data' => ['url' => route('alerts.index', [], false)],
        ]));

        $result = $sender->send($notification);

        return $result['sent'] > 0
            ? back()->with('success', 'Aviso de prueba enviado.')
            : back()->with('error', 'No ha llegado a ningún dispositivo. Mira que el móvil tenga permisos de aviso y conexión.');
    }
}
