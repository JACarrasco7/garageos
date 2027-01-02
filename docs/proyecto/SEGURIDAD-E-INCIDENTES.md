# Seguridad e incidentes

Actualizado: 01/01/2027. Es una lista de comprobación, no un certificado. Los textos legales y de privacidad los debe revisar un profesional (ver [PRIVACIDAD-REGISTRO.md](PRIVACIDAD-REGISTRO.md)).

## Qué está cubierto y con qué prueba

Los archivos de prueba están en `tests/` y se ejecutan con `php artisan test`.

| Riesgo | Qué hay puesto | Prueba que lo demuestra |
|---|---|---|
| Ver o tocar datos de otra persona | Comprobación de permisos en rutas con id de coche, documento, factura, foto, anuncio, solicitud de importación y panel de administración. | `tests/Feature/Security/CrossAccessTest.php:576` («usuario B no puede ver, tocar, borrar ni descargar recursos de A») y `:764` (clasificación de todas las rutas con parámetro). |
| Compartir un coche con permisos | Cada permiso de ver o hacer abre solo lo suyo; sin permiso no viaja el dato; el invitado no puede cambiar permisos, compartir, transferir ni borrar. | `tests/Feature/Modules/Vehicle/SharePermissionsTest.php:241`, `:297`, `:329`, `:336`, `:486`, `:552`. |
| Enlaces y QR públicos | El enlace con token funciona sin sesión; un token ajeno no filtra datos; las descargas comprueban permiso y que el recurso sea del coche. | `tests/Feature/Security/CrossAccessTest.php:663`; `SharePermissionsTest.php:424`, `:552`, `:620`. |
| Ficheros privados | Facturas y fotos privadas se guardan en disco privado y solo las descarga su dueño o quien tenga permiso. | `tests/Feature/Security/PrivateFilesTest.php:41`, `:56`, `:89`. |
| Subidas de archivos | Tipo, tamaño y extensión comprobados: documentos PDF o imagen hasta 10 MB; fotos de coche JPG, PNG o WEBP hasta 20 MB; factura del escáner hasta 10 MB; fotos de quedada hasta 20 MB. | `tests/Feature/Modules/Documents/DocumentTest.php:95`, `:112`; `VehiclePhotoControllerTest.php:64`; `InvoiceScanUploadTest.php:9`; `TripsTest.php:569`. |
| Entrada y contraseñas | Contraseña con hash de Laravel; freno a intentos fallidos con aviso en español; registro y contacto con tope de peticiones. | `tests/Feature/Auth/AuthenticationTest.php:43`; `tests/Feature/Security/RateLimitTest.php:9`, `:16`. |
| Verificación de correo | Sin correo verificado no se entra en pantallas privadas; el enlace de verificación no sale del servidor fuera de local. | `tests/Feature/Auth/EmailVerificationTest.php:75`, `:102`, `:121`. |
| Robo de sesión | Cambiar la contraseña cierra las demás sesiones e invalida «recordarme»; recuperar la contraseña cierra todas las sesiones. | `tests/Feature/Auth/PasswordUpdateTest.php:54`; `tests/Feature/Auth/PasswordResetTest.php:94`. |
| Cabeceras y navegador | CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` y `Permissions-Policy` (cámara y micrófono bloqueados; ubicación solo en la propia web). HSTS solo con HTTPS fuera de local. | `tests/Feature/Security/SecurityHeadersTest.php:3`, `:11`, `:32`, `:57`. |
| Proxy HTTPS | Si hay un proxy delante, se configura `TRUSTED_PROXIES` para reconocer la petición como segura y enviar HSTS. | `tests/Feature/Security/SecurityHeadersTest.php:57`. |
| Registro de seguridad | Entradas fallidas, bloqueos, cambios y recuperaciones de contraseña, cuenta borrada y traspaso aceptado, con id e IP y sin correo ni contraseña. Se guarda 30 días. | `tests/Feature/Security/SecurityLogTest.php:27`, `:35`, `:63`, `:81`, `:98`, `:125`, `:140`. |
| Conservación de datos | Borra invitaciones y traspasos caducados, copias y temporales, fotos de factura sin confirmar, registros antiguos y conversaciones con IA pasados los plazos. | `tests/Feature/Security/RetentionTest.php:23`, `:47`, `:72`. |
| Exportar y borrar | El mapa de datos personales obliga a tratar toda tabla con `user_id`; la exportación incluye fotos públicas y privadas; borrar la cuenta elimina también fotos privadas y miniaturas. | `tests/Feature/Security/PrivacyCoverageTest.php:22`, `:38`, `:81`; `DataExportTest.php`; `DeleteAccountTest.php`. |
| Copias de seguridad | La copia diaria guarda base de datos, documentos y fotos, verifica el zip, avisa si falla y se limpia según los plazos; una copia local `.dump` o `.zip` se restaura en una base vacía y se comprueba que existen las tablas principales y que hay usuarios. | `tests/Feature/BackupConfigTest.php`; `tests/Feature/ProbarCopiaTest.php`; `tests/Feature/Security/PrivateFilesTest.php:136`; ver [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md). |
| Lectura con IA | Sin permiso del usuario no se envía nada; el permiso se guarda con fecha, se puede retirar y se borra con la cuenta; los límites diarios por usuario y globales cortan las lecturas; los PDF y el permiso de circulación no se mandan como imagen. | `tests/Feature/Modules/Identity/AiInvoiceConsentTest.php:17`, `:34`; `AiDocumentConsentTest.php:17`, `:34`; `ReadInvoiceTest.php:281`, `:308`; `DocumentReaderFailureTest.php:153`, `:173`, `:185`; `DocumentAiProvidersTest.php:337`; `DocumentReviewStoreTest.php:213`. |
| Segundo paso (TOTP) | Opcional para todos. Código de 6 dígitos de la app de autenticación (SHA-1, 30 s, margen de reloj), secreto cifrado con la clave de la app, 8 códigos de recuperación con hash que se gastan al usarse, 5 intentos fallidos bloquean 5 minutos, y se pide la contraseña para activarlo o quitarlo. El QR se genera en el servidor (no sale a terceros). | `tests/Feature/Modules/Identity/TwoFactorTest.php`; `tests/Unit/Modules/Identity/TotpTest.php`. |
| Avisos en el móvil (Web Push) | Suscripciones por usuario y dispositivo; un fallo o un 404/410 del servicio de push no rompe nada y borra solo la suscripción caducada; el aviso sale sin matrícula ni datos privados. | `tests/Feature/Modules/Alerts/PushSubscriptionTest.php`; `tests/Unit/Modules/Alerts/SendPushJobTest.php`. |

### Lo que todavía no está cubierto o está pendiente

- Copias de seguridad: están probados en local la configuración, las tareas programadas, que `backup:run` genera y verifica la copia, y que una copia local `.dump` o `.zip` se restaura en una base vacía y tiene datos (`tests/Feature/BackupConfigTest.php`, `tests/Feature/ProbarCopiaTest.php`). **No está probado que una copia programada de producción se pueda restaurar en el servidor**, ni desde el repositorio se puede comprobar que exista o dónde está: ver [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md) y [DESPLIEGUE.md](DESPLIEGUE.md).
- Textos legales y de privacidad: borradores pendientes de revisión por un profesional.
- Contacto y responsable de incidentes: [por decidir].
- Avisos automáticos al dueño cuando hay un acceso raro o cae la web: hoy se escribe en el registro, pero nadie recibe un aviso.
- Auditoría de dependencias de JavaScript (`npm audit`): no está automatizada; se revisa a mano en [MANTENIMIENTO.md](MANTENIMIENTO.md).
- Autenticación en dos pasos: existe como segundo paso TOTP opcional (ver más abajo), pero no está forzado a nadie.
- Repetición a mano de todo el control de acceso antes de abrir a más gente: pendiente.
- Prueba de carga y de recuperación completa en producción: pendientes.

## Segundo paso (TOTP): cómo se usa y cómo se recupera

- Cualquier cuenta puede activarlo en **Perfil > Verificación en dos pasos**: se pide la contraseña, se escanea el QR (o se copia la clave) en una app de autenticación y se confirma con el primer código de 6 dígitos. Al activarlo se enseñan una sola vez **8 códigos de recuperación**; cada uno sirve una sola vez.
- Quitarlo vuelve a pedir la contraseña. Superadmin y moderadores ven un aviso fijo para activarlo, pero nadie está obligado.
- Al entrar: primero correo y contraseña; después la pantalla del código (de la app o uno de recuperación). Tras 5 intentos fallidos se bloquea la pantalla 5 minutos; las entradas fallidas quedan en el registro de seguridad.
- **Recuperación si se pierde el móvil y los códigos**, desde el servidor (SSH o consola de Forge):

  ```bash
  php artisan two-factor:quitar correo@ejemplo.com
  ```

  El usuario vuelve a entrar solo con su contraseña; conviene que la cambie y reactive el segundo paso. El comando no imprime secretos ni códigos, solo el correo y si se ha quitado o no.
- Dónde se guarda: en la tabla `users` se guardan cifrados (clave de la app) `two_factor_secret` y `two_factor_recovery_codes`; los códigos de recuperación son hashes. Se borran con la cuenta y se exportan (solo si están activados, como «Sí/No») en la copia de datos.

## Plan de incidentes

«Quién decide» queda **[por decidir]** en todos los tipos: falta poner nombre y forma de contacto. Mientras no esté, la decisión la toma quien esté al cargo en ese momento y lo anota en [CAMBIOS.md](CAMBIOS.md).

### 1. Caída de la web

**Señales:** la web no carga, `/up` falla, errores repetidos en `laravel.log` o aviso de Forge.

**Contener:**
1. Comprobar si el fallo es de la web, de la base de datos o del servidor.
2. Si hay un cambio reciente, volver atrás el código o la base según [DESPLIEGUE.md](DESPLIEGUE.md).
3. Si no se puede arreglar rápido, poner la web en mantenimiento (`php artisan down`) para que el error no siga creciendo.
4. Anotar hora de inicio, qué se hizo y cuándo volvió.

**Quién decide:** [por decidir].

**Mensaje base para usuarios:** «Estamos teniendo un problema técnico y la web no está disponible. Tus datos están guardados. Volvemos lo antes posible y avisaremos cuando esté arreglado.»

**72 horas:** no aplica aviso por protección de datos, salvo que durante la caída se haya perdido o expuesto información personal; en ese caso se trata como fuga o pérdida de datos.

### 2. Fuga o acceso indebido a datos

**Señales:** alguien ve datos de otra cuenta, aparece una clave en un sitio público, acceso raro en el registro de seguridad o aviso de un usuario.

**Contener:**
1. Poner la web en mantenimiento (`php artisan down`) si el acceso sigue abierto.
2. Cortar la vía de entrada: cambiar la contraseña afectada, revocar claves o tokens (GitHub, Forge, Brevo, OpenRouter, DeepSeek, APIVehiculo, Stripe) y cerrar sesiones.
3. Guardar pruebas del acceso (registros, fechas, IP) sin borrarlas.
4. Corregir la causa y volver a abrir solo cuando esté comprobado.
5. Evaluar qué datos personales se han visto afectados.

**Quién decide:** [por decidir].

**Mensaje base:** «Hemos detectado un acceso no autorizado a datos. Estamos investigando y protegiendo las cuentas. Si te afecta, te escribiremos con lo que tienes que hacer. Mientras tanto, cambia tu contraseña si la usabas también en otro sitio.»

**72 horas:** si hay datos personales afectados y riesgo para las personas, hay que valorar el aviso a la autoridad de protección de datos (AEPD) en un máximo de 72 horas desde que se conoce el incidente, y avisar a los afectados si el riesgo es alto. Si no se avisa, hay que dejar por escrito por qué. Esto lo decide [por decidir] con asesoramiento profesional.

### 3. Pérdida de datos

**Señales:** falta información, la base está dañada, un borrado afecta a más gente de la que debía o una copia no restaura.

**Contener:**
1. Parar la web o el proceso que esté borrando (`php artisan down`), para que no se pierda más.
2. No sobrescribir la base actual ni las copias.
3. Restaurar la última copia buena en una base temporal y comprobar tablas y filas.
4. Restaurar en producción siguiendo [DESPLIEGUE.md](DESPLIEGUE.md).
5. Apuntar qué se ha recuperado y qué se ha perdido.

**Quién decide:** [por decidir].

**Mensaje base:** «Hemos perdido datos y estamos restaurando la última copia. Algunos cambios recientes pueden faltar. Te diremos cuáles y cuándo estarán recuperados.»

**72 horas:** si la pérdida afecta a datos personales, se valora igual que en una fuga (aviso a la AEPD en 72 horas si hay riesgo). Si no, no aplica.

### 4. Gasto de IA disparado

**Señales:** uso anormal de OpenRouter o DeepSeek, aviso de DeepSeek por pasar de 20 usos al día, factura mayor de lo esperado o error de saldo.

**Contener:**
1. Bajar o poner a cero los topes (`DOC_AI_DAILY_LIMIT`, `DOC_AI_DAILY_LIMIT_PER_USER`, `DEEPSEEK_DAILY_LIMIT`) o dejar la lectura con IA sin efecto retirando las claves en el servidor.
2. Si el gasto viene de una clave filtrada, cambiarla.
3. Revisar los registros del lector de documentos (proveedor, modelo, código y duración; no guardan el contenido ni las claves) y `php artisan documentos:estado`.
4. La app sigue funcionando: los trabajos se pueden apuntar a mano.

**Quién decide:** [por decidir].

**Mensaje base (si la lectura con IA se pausa):** «La lectura con IA está pausada temporalmente para revisar el gasto. Puedes seguir apuntando tus trabajos y facturas a mano.»

**72 horas:** no aplica aviso de protección de datos, salvo que el gasto venga de una fuga de datos o claves; entonces se trata como fuga.

## Simulacro de 30 minutos

Se hace una vez antes de abrir a más gente, con reloj en marcha. Sirve para saber si el plan funciona sin esperar a un incidente real. [por decidir] quién hace de dirección, quién de técnico y quién de comunicación.

| Minutos | Qué se hace | Qué se apunta |
|---|---|---|
| 0 a 3 | Se elige un incidente simulado (por ejemplo, «la web no carga» o «se ha visto una factura de otro»). Se avisa a todos los participantes de que es un simulacro. | Hora de inicio y tipo elegido. |
| 3 a 6 | Contener: poner en mantenimiento o cortar la vía de entrada. Sin tocar datos reales de usuarios. | Quién lo hizo y cuánto tardó. |
| 6 a 10 | Comprobar el alcance: qué está caído, qué datos podrían estar afectados. | Qué se sabe y qué falta por saber. |
| 10 a 14 | Probar una copia: en local, `php scripts/probar-copia.php` (restaura en una base vacía la última copia `.dump` de `app:migrate-local` o el `.zip` de `backup:run` y comprueba datos; ver [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md)). En producción, revisar que la copia del día existe en `BACKUP_DISKS` y que se sabe descargar; desde el repositorio no se puede comprobar. | Si la copia restaura y cuánto tarda. |
| 14 a 18 | Comprobar la web y los datos como en [DESPLIEGUE.md](DESPLIEGUE.md) (salud, portada, entrar, coche). | Resultado de cada comprobación. |
| 18 a 22 | Escribir el mensaje con la plantilla del tipo de incidente, sin datos personales ni culpables. | Mensaje final y quién lo revisó. |
| 22 a 26 | Decidir si hace falta aviso en 72 horas (solo fuga o pérdida de datos personales) y quién lo decide. | Decisión y motivo. |
| 26 a 30 | Revisar el simulacro: qué falló, qué falta (contacto, clave, copia, permiso) y quién lo arregla. | Lista de fallos y fecha para repetir. |

Al terminar, se anota en [CAMBIOS.md](CAMBIOS.md) la fecha del simulacro, lo que falló y las tareas que quedan. Si algún paso no se pudo hacer, el simulacro no se da por bueno.
