<?php

namespace App\Modules\Alerts\Support;

use App\Modules\Alerts\Models\Notification;

/**
 * El texto que sale en el móvil. Nunca lleva matrícula, bastidor ni nombres ajenos:
 * solo dice de qué es el aviso y adónde lleva al tocarlo.
 */
final class PushText
{
    /** Avisos de un coche (reglas de aviso: itv, seguro, aceite, impuesto, revisión...). */
    private const VEHICLE_ALERTS = [
        'itv' => 'Aviso de ITV',
        'seguro' => 'Aviso del seguro',
        'aceite' => 'Aviso de mantenimiento',
        'impuesto' => 'Aviso del impuesto de circulación',
        'revision' => 'Aviso de revisión',
        'neumaticos' => 'Aviso de neumáticos',
        'bateria' => 'Aviso de batería',
        'custom' => 'Aviso de tu coche',
    ];

    /**
     * @return array{title: string, body: string, url: string}|null null si este aviso no sale por push.
     */
    public static function for(Notification $notification): ?array
    {
        $url = (string) ($notification->data['url'] ?? '');

        return match (true) {
            isset(self::VEHICLE_ALERTS[$notification->type]) => [
                'title' => self::VEHICLE_ALERTS[$notification->type],
                'body' => 'Toca para ver el detalle en Avisos.',
                'url' => $url ?: route('alerts.index', [], false),
            ],
            $notification->type === 'km_reminder' => [
                'title' => 'Actualiza los kilómetros',
                'body' => 'Llevas días sin apuntar los kilómetros de tu coche.',
                'url' => $url ?: route('dashboard', [], false),
            ],
            $notification->type === 'mensaje' => [
                'title' => 'Mensaje nuevo',
                'body' => 'Tienes un mensaje de un anuncio. Toca para leerlo.',
                'url' => $url,
            ],
            $notification->type === 'taller' => [
                'title' => 'Presupuesto',
                'body' => 'Tienes novedades en un presupuesto. Toca para verlo.',
                'url' => $url ?: route('quotes.index', [], false),
            ],
            $notification->type === 'traspaso' => [
                'title' => 'Traspaso de un coche',
                'body' => 'Tienes un traspaso pendiente. Toca para verlo.',
                'url' => $url ?: route('dashboard', [], false),
            ],
            in_array($notification->type, ['comentario', 'comunidad', 'compartido', 'quedada'], true) => [
                'title' => 'Novedad en la comunidad',
                'body' => 'Toca para ver la novedad.',
                'url' => $url ?: route('dashboard', [], false),
            ],
            default => $url !== '' && $notification->channel === 'in_app'
                ? ['title' => 'Nuevo aviso en GarageOS', 'body' => 'Toca para verlo.', 'url' => $url]
                : null,
        };
    }
}
