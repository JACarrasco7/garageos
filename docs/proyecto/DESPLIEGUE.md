# Despliegue, copias y marcha atrás

Actualizado: 01/01/2027. Guía para la persona que mantiene la web. No guardes claves ni contraseñas en este documento.

## Cómo está publicado

- **Web:** https://garaje-os.on-forge.com
- **Código:** GitHub privado `JACarrasco7/garageos`, rama `master`.
- **Servidor:** Laravel Forge, con PostgreSQL. Al subir cambios a `master`, Forge despliega.
- **Correo:** Brevo.
- **Matrícula y bastidor:** APIVehiculo.
- **Lectura con IA:** OpenRouter y DeepSeek.

La integración continua está en `.github/workflows/ci.yml`: en cada subida a `master` (y en los cambios propuestos) ejecuta el formato con Pint, la batería de PHP con la base SQLite de `phpunit.xml`, las pruebas de JavaScript (`npm test`) y la compilación (`npm run build`). No despliega ni usa secretos: el despliegue lo sigue haciendo Forge al subir a `master`.

## Subir un cambio

1. Haz los cambios en una rama o en una copia de trabajo.
2. Pasa las pruebas y el formato antes de subir:
   ```bash
   ./vendor/bin/pint --test
   php artisan test
   npm test
   npm run build
   ```
3. Sube el cambio a `master` (o integra la rama en `master` y súbela).
4. Espera a que Forge termine el despliegue y pasa la lista de comprobación de la subida (apartado siguiente).
5. No subas claves, `.env`, copias de la base ni documentos con datos personales.

### robots.txt

El texto de `/robots.txt` se genera desde un único sitio: `app/Support/RobotsTxt.php`. Lo usan tanto el controlador de la ruta `/robots.txt` como el comando `php artisan robots:export`, que escribe el fichero físico `public/robots.txt` con la dirección que tenga `APP_URL` en ese momento (no hay dominio escrito a mano en el código).

Para que los buscadores lo lean con un 200, el fichero físico tiene que existir en el servidor: el nginx de Forge tiene `location = /robots.txt` y, si el fichero no está, responde 404 aunque Laravel sepa atender la ruta. `public/robots.txt` no se guarda en Git (está en `.gitignore`) porque lleva el dominio de `APP_URL` de cada entorno y no debe viajar del local a producción. Se regenera solo al instalar dependencias (`composer install` ejecuta `php artisan robots:export` en `post-autoload-dump`), así que en el despliegue de Forge queda con la dirección de `APP_URL` del servidor. Si tu guion de despliegue no ejecuta los scripts de Composer, añade `php artisan robots:export` después de `composer install` (o lánzalo a mano tras cada subida). En local se regenera igual con `php artisan robots:export` o al ejecutar `composer install`.

### Cabeceras repetidas

Si en las respuestas aparecen dos `X-Frame-Options` (por ejemplo `DENY` y `SAMEORIGIN`), no es del código de Laravel: es la configuración de nginx de Forge, que añade una cabecera mientras la aplicación añade otra. Hay que corregirlo en la configuración de nginx del servidor (dejar una sola), no en la aplicación.

## Lista de comprobación tras cada subida

Márcala entera después de cada despliegue. Si algo falla, no des la subida por buena: vuelve atrás (apartado «Volver atrás el código») y anótalo en [CAMBIOS.md](CAMBIOS.md).

- [ ] Abre `https://garaje-os.on-forge.com/up`: debe responder correctamente (es la prueba de salud de Laravel).
- [ ] Abre `https://garaje-os.on-forge.com/robots.txt`: debe responder 200 y la línea `Sitemap:` debe llevar el dominio de la web (si no, ejecuta `php artisan robots:export` en el servidor).
- [ ] Abre la portada, `/ayuda` y `/privacidad`: deben cargar sin errores.
- [ ] Entra con una cuenta de prueba y recorre: inicio, «Mis coches», un coche, «ITV», «Compartir» y «Ayuda».
- [ ] Reinicia la cola para que los procesos tomen el código nuevo (`php artisan queue:restart` en el servidor).
- [ ] Mira los registros del servidor:
  - `storage/logs/laravel.log`: errores de la aplicación.
  - `storage/logs/seguridad-*.log`: accesos fallidos, bloqueos, cambios de contraseña, borrado de cuenta y traspasos.
- [ ] Comprueba que la cola no tiene trabajos fallidos (`php artisan queue:failed`) y que el vigilante de cola está activo.
- [ ] Comprueba que las tareas programadas se ejecutan (apartado «Cron y cola»).
- [ ] Si el cambio toca correos o avisos, provoca un aviso de prueba y comprueba que llega y que abrir su enlace de baja no da de baja hasta pulsar el botón.
- [ ] Si el cambio toca pantallas o textos de uso, comprueba que [MANUAL.md](MANUAL.md), [PREGUNTAS.md](PREGUNTAS.md) y la página «Ayuda» dicen lo mismo que la app, y anota el cambio en [CAMBIOS.md](CAMBIOS.md).

## Volver atrás el código

La forma segura es deshacer el cambio con un commit nuevo y volver a subir:

1. Averigua el commit que quieres deshacer: `git log --oneline`.
2. Crea la marcha atrás: `git revert <commit>`.
3. Sube `master`: `git push origin master`.
4. Forge despliega esa versión y repites las comprobaciones.

No reescribas la historia de `master` ni borres commits ya publicados. Si Forge permite reactivar un despliegue anterior desde su panel, [por decidir] si se usa como atajo; la marcha atrás con `git revert` deja constancia en el repositorio.

## Volver atrás la base de datos

Los pasos exactos, los comandos y las comprobaciones de datos están en [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md). En resumen, antes de tocar la base de producción:

1. Avisa a quien decide (ver [SEGURIDAD-E-INCIDENTES.md](SEGURIDAD-E-INCIDENTES.md)).
2. Pon la web en mantenimiento (`php artisan down`) y haz una copia nueva de la base actual antes de restaurar.
3. Descarga la última copia buena y descomprímela. Dentro va la base (PostgreSQL) y los documentos y fotos (`storage/app/private` y `storage/app/public`).
4. Restaura en una base vacía o temporal primero y comprueba que tiene las tablas y filas esperadas; solo entonces cambia la base de la app a la restaurada, sin borrar la anterior hasta comprobar que la web funciona. No escribas la contraseña en la línea de comandos: pásala por el entorno del proceso.
5. Copia los documentos y fotos de la copia a `storage/app/private` y `storage/app/public` con los permisos del servidor.
6. Reinicia la cola, quita el mantenimiento (`php artisan up`) y comprueba la web con la lista de la subida. Anota en [CAMBIOS.md](CAMBIOS.md) qué se ha restaurado y qué se ha perdido.

En local se puede probar la restauración sin tocar la base de la app:

```bash
php scripts/probar-copia.php
```

El script elige la copia local más reciente (`.dump` de `storage/app/private/backups-local` de `app:migrate-local` o `.zip` de `backup:run`), la restaura en una base temporal vacía, comprueba que existen las tablas principales y que hay usuarios, enseña las filas y borra la base temporal al terminar. También acepta la ruta de una copia concreta como argumento. **Solo funciona en local**: en producción se niega a ejecutarse. Los pasos completos y los casos en que falla están en [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md). No se puede comprobar desde el repositorio si la copia programada de producción se está restaurando ni dónde: [por decidir] dónde y quién hace la prueba completa de restauración en producción antes de abrir a más gente.

## Copias de seguridad

La configuración está en `config/backup.php` y usa el paquete de copias de Laravel.

- **Qué guarda:** la base de datos PostgreSQL y las carpetas de documentos y fotos (`storage/app/private` y `storage/app/public`). El código está en Git.
- **Cifrado:** `BACKUP_ARCHIVE_PASSWORD`.
- **Destino:** los discos indicados en `BACKUP_DISKS`. Por defecto es `local`. Una copia en el mismo servidor no protege de perder el servidor: [por decidir] el disco externo que se usará en producción.
- **Cuándo:** cada día a las 02:00 (`backup:run`), limpieza a las 03:00 (`backup:clean`), vigilancia a las 04:00 (`backup:monitor`).
- **Cuánto se guarda:** 7 días todas, 16 días las diarias, 8 semanas las semanales, 4 meses las mensuales y 2 años las anuales; como máximo 5.000 MB.
- **Avisos:** si una copia falla, está dañada o falla la limpieza, se envía un correo a `BACKUP_NOTIFICATIONS_EMAIL` (o, si está vacío, a `MAIL_FROM_ADDRESS`). Hace falta que el correo funcione.
- **Probado en local:** la configuración (incluye la base de datos y la carpeta privada, cifra solo si hay contraseña y avisa si falla), las tareas programadas y que `backup:run` vuelca la base, comprime y verifica el zip y lo copia al disco. También está probado que una copia local `.dump` o `.zip` se restaura en una base vacía y tiene datos (`tests/Feature/BackupConfigTest.php`, `tests/Feature/MigrateLocalTest.php` y `tests/Feature/ProbarCopiaTest.php`; ver [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md)).
- **Sin probar:** estas copias programadas no se han restaurado nunca en producción. Hasta que alguien haga y anote una restauración completa de una copia programada en el servidor, no se pueden dar por buenas.

## Cargar los datos de base (motores y talleres)

Los ficheros de partida están en `database/data/`:

- `motores.csv`: catálogo de motores de la DGT (marca, modelo, combustible, potencia, emisiones, años y matriculaciones). Son datos agregados de vehículos, sin datos personales.
- `osm-talleres.json`: talleres de OpenStreetMap de la provincia de Huelva. Son fichas públicas de negocios (nombre, dirección, teléfono, web y horario del taller); no traen datos de clientes ni de particulares.

En el servidor, después de desplegar, hay que ejecutar los dos comandos:

```bash
php artisan engines:import database/data/motores.csv
php artisan workshops:import-osm database/data/osm-talleres.json
```

Se pueden repetir sin miedo: la segunda vez actualizan lo que ya existe en lugar de duplicarlo. Los talleres que ya ha reclamado un taller no se tocan. Los talleres que vienen de OpenStreetMap se muestran en la web con el texto «Datos de OpenStreetMap». Al terminar, cada comando dice cuántos motores o talleres ha creado, actualizado y descartado; si descarta alguno, indica la línea o el elemento y el motivo.

## Variables obligatorias

Nombres solo, sin valores. Los valores van en el `.env` del servidor o en el panel de Forge, nunca en el repositorio ni en el chat.

| Para qué | Nombres |
|---|---|
| Aplicación | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` |
| Base de datos | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (opcional: `PG_DUMP_DIR`) |
| Sesiones y seguridad | `SESSION_DRIVER`, `SESSION_SECURE_COOKIE`, `TRUSTED_PROXIES` (si hay proxy delante) |
| Legal | `LEGAL_CONTROLLER_NAME`, `LEGAL_CONTROLLER_EMAIL` |
| Correo (Brevo) | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` |
| Matrícula y bastidor | `VEHICLE_LOOKUP_DRIVER`, `APIVEHICULO_API_KEY` (opcional: `APIVEHICULO_BASE_URL`, `APIVEHICULO_DAILY_LIMIT`, `APIVEHICULO_DAILY_LIMIT_PER_USER`) |
| Lectura con IA y asistente | `DOC_AI_OPENROUTER_KEY`, `DOC_AI_OPENROUTER_MODELS`, `DEEPSEEK_API_KEY` o `DEEPSEEK_KEY_FILE`, `DOC_FALLBACK_DEEPSEEK`, `ADMIN_EMAIL` |
| Límites de IA | `DOC_AI_DAILY_LIMIT_PER_USER`, `DOC_AI_DAILY_LIMIT`, `DEEPSEEK_DAILY_LIMIT` |
| Cola y almacenamiento | `QUEUE_CONNECTION`, `CACHE_STORE`, `FILESYSTEM_DISK` |
| Copias | `BACKUP_DISKS`, `BACKUP_NOTIFICATIONS_EMAIL`, `BACKUP_ARCHIVE_PASSWORD` |
| Conservación (opcional) | `RETENTION_SECURITY_LOGS_DAYS`, `RETENTION_EXPIRED_INVITATIONS_DAYS`, `RETENTION_EXPORTS_DAYS`, `RETENTION_AI_READINGS_DAYS`, `RETENTION_TEMP_FILES_DAYS`, `RETENTION_AI_CHAT_DAYS` |
| Pagos (aparcado) | `STRIPE_SECRET`, `STRIPE_PUBLISHABLE_KEY`, `STRIPE_CLIENT_ID`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_PRICE_PRO`, `STRIPE_PRICE_IMPORTER` |
| Reseñas de Google (opcional) | `GOOGLE_PLACES_API_KEY`, `GOOGLE_PLACES_DAILY_LIMIT` |
| Errores (opcional) | `SENTRY_LARAVEL_DSN`, `SENTRY_TRACES_SAMPLE_RATE` |
| Avisos en el móvil (opcional, Web Push) | `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` |

En producción hay que poner `APP_ENV` en modo producción, `APP_DEBUG` desactivado y `SESSION_SECURE_COOKIE` activado. Los valores concretos van en el panel del servidor. [por decidir] quién guarda la lista de dónde está cada clave.

### Avisos en el móvil (Web Push): generar y poner las claves VAPID

Los avisos en el móvil son Web Push estándar (VAPID), sin Firebase. Si faltan las claves, el interruptor de «Avisos en este dispositivo» no aparece en Perfil y no se manda nada.

1. Genera el par de claves en tu ordenador o en el servidor:
   ```bash
   php artisan webpush:claves
   ```
   Salen dos líneas: `VAPID_PUBLIC_KEY=...` (pública) y `VAPID_PRIVATE_KEY=...` (privada).
2. En Laravel Forge, abre la site, entra en **Environment** y pega las dos líneas (y, si quieres, `VAPID_SUBJECT=mailto:tu@correo.com`, que por defecto usa `APP_URL`).
3. Guarda y espera a que Forge reinicie la cola (`php artisan queue:restart`).
4. Entra en tu perfil: en **Perfil > Avisos** debe aparecer el interruptor.

No pegues claves reales en documentos, tickets, commits ni logs. Si crees que la privada se ha filtrado, genera un par nuevo y sustitúyelo en Forge: las suscripciones existentes dejarán de recibir hasta que cada dispositivo vuelva a activar el interruptor.

## Cron y cola

### Cron

En el servidor tiene que haber una tarea cada minuto que ejecute el planificador de Laravel (en Forge se configura en el panel del servidor):

```bash
php artisan schedule:run
```

Tareas programadas en `routes/console.php` (hora del servidor):

| Hora | Tarea |
|---|---|
| Cada minuto | Latido del programador (lo comprueba `app:comprobar-produccion`) |
| 02:00 | Copia de seguridad (`backup:run`) |
| 03:00 | Limpieza de copias antiguas (`backup:clean`) |
| 03:30 | Borrado de datos caducados (`privacy:purge`) |
| 04:00 | Vigilancia de copias (`backup:monitor`) |
| 08:00 | Avisos de vehículos (`EvaluateAlertsJob`) |
| 08:10 | Aviso de matrículas temporales (`import:check-plates-expiry`) |
| 09:00 | Recordatorio de quedadas (`meetups:remind`) |

### Cola

La cola configurada es la de base de datos (`QUEUE_CONNECTION`, ver `config/queue.php`). Envían trabajo a la cola los avisos, los correos, los avisos push y la lectura de documentos.

En producción hace falta un proceso que quede siempre encendido:

```bash
php artisan queue:work --sleep=3 --tries=3
```

En Forge se configura como proceso o «daemon». El archivo `supervisord.conf` del repositorio es antiguo (usa Redis, Horizon y `/var/www/html`). [por decidir] si se actualiza o se borra.

Comprobaciones útiles:

```bash
php artisan queue:failed
php artisan queue:restart
```

Sin cola en marcha, los correos y avisos se quedan en la tabla de trabajos y los usuarios no los reciben. `php artisan queue:restart` reinicia el proceso después de un despliegue.
