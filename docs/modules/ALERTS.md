# Avisos

Avisan de lo que le toca al coche por fecha, por kilómetros o por lo que llegue antes.

## Tipos

| Tipo | De dónde sale la fecha |
|---|---|
| ITV | La pone el usuario, sale de una ITV subida o se propone por antigüedad (`ItvCalendar`) |
| Seguro | La pone el usuario o sale de una póliza subida |
| Aceite | Se coloca solo al apuntar un cambio: 10.000 km o 12 meses |
| Impuesto, revisión, neumáticos, batería | Los añade el usuario |
| Otro (`custom`) | Lleva el nombre que ponga el usuario. También se crea desde «Avísame para la próxima vez» al apuntar un trabajo |

«Hecho» pasa seguro, impuesto y revisión al año siguiente. El resto se queda sin fecha hasta que se ponga otra.

## Cómo se envían

- `EvaluateAlertsJob`, a diario a las 08:00 (`routes/console.php`). Hace falta `php artisan schedule:run` cada minuto en el servidor.
- Un aviso al entrar en el margen (30 días o 1.000 km por defecto) y otro al vencer. No se repite mientras no cambie la fecha o los km.
- Se ve en la app y llega por correo (`VehicleAlertMail`). El envío al móvil está preparado, pero necesita configurar Firebase.

## Rutas

`GET /alerts`, `POST /alerts/read`, `POST /alerts/{notification}/read`, `POST /vehicles/{vehicle}/alert-rules`, `PUT|DELETE /alert-rules/{rule}`, `POST /alert-rules/{rule}/complete`.
