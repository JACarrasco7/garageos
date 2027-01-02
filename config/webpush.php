<?php

return [

    /*
    | Avisos en el móvil con Web Push (VAPID). Las claves se generan con
    | `php artisan webpush:claves` y se ponen en el .env del servidor.
    | Si falta cualquiera de las dos, el interruptor no aparece en Perfil.
    */

    'vapid' => [
        'public_key' => (string) env('VAPID_PUBLIC_KEY', ''),
        'private_key' => (string) env('VAPID_PRIVATE_KEY', ''),
        'subject' => (string) env('VAPID_SUBJECT', env('APP_URL', 'mailto:hola@garageos.com')),
    ],

    // Cuántas horas vale el JWT del envío (Web Push admite como máximo 24).
    'jwt_ttl_hours' => 12,

    // Servicios de push conocidos: solo se aceptan suscripciones con https en estos anfitriones.
    // Evita que la app haga peticiones a direcciones internas o ajenas (SSRF). Un dominio con
    // `*.` vale para él y sus subdominios, no para el dominio a secas.
    'allowed_hosts' => [
        'fcm.googleapis.com',
        '*.push.services.mozilla.com',
        '*.notify.windows.com',
        'web.push.apple.com',
        '*.push.apple.com',
    ],

    // Segundos de espera de la petición al servicio de push (FCM/Mozilla/Apple).
    'timeout' => 10,

    'icon' => '/icons/icon-192.png',

];
