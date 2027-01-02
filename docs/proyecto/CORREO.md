# Correo en GarageOS

## Tiempo máximo de espera

`config/mail.php` fija `MAIL_TIMEOUT` (10 segundos por defecto) en el buzón SMTP.
Laravel lo pasa al `SocketStream` de Symfony, que lo usa tanto para conectar
(`stream_socket_client`) como para leer del servidor (`stream_set_timeout`).
Si el servidor SMTP (Brevo en producción) no responde, el intento falla a los
10 segundos como mucho y la web no se queda colgada.

Añade `MAIL_TIMEOUT=10` en `.env` si quieres cambiar ese límite.

## Correos que se envían en la petición

Son los que el usuario pide y espera en pantalla. Van envueltos en
`App\Support\MailDelivery`; si fallan, se registra el fallo en
`App\Support\EmailFailures`, la acción principal se mantiene y la pantalla
muestra «No hemos podido enviar el correo. Inténtalo más tarde.». Nunca se dice
«enviado» si no salió.

| Envío | En petición o en cola | Qué pasa si falla |
|---|---|---|
| Registro: correo de verificación (`VerifyEmail`) | En petición (`MailDelivery`) | La cuenta queda creada e iniciada; aviso de error y no se dice que se envió |
| Reenviar verificación | En petición (`MailDelivery`) | Aviso de error en la pantalla de verificar; no dice «enviado» |
| Cambiar correo sin verificar: verificación al correo nuevo | En petición (`MailDelivery`) | El correo se cambia igualmente; aviso de error |
| Recuperar contraseña (`ResetPassword`) | En petición (`MailDelivery`) | Mismo aviso de error exista o no la cuenta: no revela si el correo está registrado |
| Cambio de correo desde Perfil: verificación al nuevo y aviso al antiguo (`EmailChangedMail`) | En petición (`MailDelivery`) | El cambio se guarda; aviso de error en Perfil |
| Invitación manual a compartir un coche (`VehicleInviteMail`, si tiene cuenta y acepta invitaciones) | En petición (`MailDelivery`) | La invitación (enlace) se crea igualmente; aviso de error y no se dice que se envió |

## Correos que van en cola

Nadie los espera en pantalla. Se encolan con `MailQueue`/`UserMailer`
(`App\Jobs\SendMailJob`) o con notificaciones `ShouldQueue`. Cada trabajo tiene
`$tries = 3`, `$backoff = [60, 300]` y `$timeout = 30`; al fallar se registra el
error (sin direcciones ni claves) en `App\Support\EmailFailures` y se ve en el
panel de administración.

| Envío | En petición o en cola | Qué pasa si falla |
|---|---|---|
| Mensaje nuevo (`NewMessageMail`) | En cola (`UserMailer`) | El mensaje y el aviso en la app quedan guardados; reintentos y fallo en `EmailFailures` |
| Taller responde a un presupuesto (`QuoteAnsweredMail`) | En cola (`UserMailer`) | El presupuesto queda respondido; reintentos y fallo registrado |
| Cliente pide presupuesto al taller (`WorkshopQuoteRequestMail`) | En cola (`UserMailer`) | El presupuesto queda guardado; reintentos y fallo registrado |
| Cambio de estado de un presupuesto (`QuoteStatusMail`) | En cola (`UserMailer`) | El cambio queda guardado; reintentos y fallo registrado |
| Trabajo apuntado en el taller (`WorkshopJobMail`) | En cola (`MailQueue`) | El trabajo queda guardado; reintentos y fallo registrado |
| Reclamación de taller resuelta (`WorkshopClaimResolvedMail`) | En cola (`MailQueue`) | La reclamación queda resuelta; reintentos y fallo registrado |
| Aviso de ITV o seguro (`VehicleAlertMail`, `SendAlertJob`) | En cola (`SendAlertJob`) | El aviso no se marca como enviado; reintentos y fallo registrado |
| Matrícula temporal a punto de caducar (`TemporaryPlateExpiringNotification`) | En cola (`ShouldQueue`) | Reintentos y fallo registrado; el resto de avisos sigue |
| Actualización de transporte (`TransportUpdateNotification`) | En cola (`ShouldQueue`) | El aviso en la app queda guardado; reintentos y fallo registrado |
| Aviso interno al administrador del lector de documentos (`DocumentAiAlertMail`) | En cola (`MailQueue`) | La lectura de documentos sigue; reintentos y fallo registrado |

## Cola

`config/queue.php` usa un `retry_after` de 180 segundos por defecto, mayor que
el `timeout` más largo de los trabajos (120 s) y que el de los correos (30 s),
para que la cola no reintente un trabajo que todavía se está ejecutando.

## Comprobar el correo

- `php artisan app:comprobar-produccion` (alias `app:check`) avisa si
  `MAIL_MAILER` es `log`/`array`/`null` o si falta un remitente válido
  (`MAIL_FROM_ADDRESS`).
- `php artisan correo:probar destinatario@ejemplo.com` manda un correo de prueba
  y dice en una línea si salió o por qué falló, sin imprimir claves ni
  contraseñas. Devuelve código de error si falla.
