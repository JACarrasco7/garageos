# Variables de entorno (propuesta de .env.example)

El bus bloquea editar `.env.example` desde el encargo, así que este documento guarda el contenido
propuesto para que el revisor lo copie a `.env.example`. Variables que se quitan por no usarse en
ningún `config/` ni en código: `BCRYPT_ROUNDS`, `BROADCAST_CONNECTION`, `STRIPE_PLATFORM_FEE_PERCENT`,
`SCRAPERAPI_API_KEY`, `SCRAPERAPI_BASE_URL`, `VITE_APP_NAME`, `VITE_SENTRY_DSN`, `DOC_AI_PROVIDER`,
`DOC_AI_FALLBACK`, `OPENROUTER_API_KEY`, `OPENROUTER_MODEL`, `FIREBASE_PROJECT_ID`, `FIREBASE_CREDENTIALS`,
`MEMCACHED_*` y `REDIS_*` (la app usa base de datos para caché, sesión y cola).

También se borra `config/firebase.php` y el proveedor `FirebaseServiceProvider` (Firebase ya no se usa:
los avisos en el móvil son Web Push estándar con VAPID).

`[PROD]` marca lo obligatorio o exigible en producción; lo comprueba `php artisan app:comprobar-produccion`.

```dotenv
# Copia este archivo a .env y rellena los valores en el servidor. Nunca subas .env al repositorio.

# Aplicación
APP_NAME=GarageOS
APP_ENV=local
# [PROD] Clave de cifrado de la app (php artisan key:generate).
APP_KEY=
# En producción debe ser false.
APP_DEBUG=true
# [PROD] Dirección pública; en producción debe empezar por https://.
APP_URL=http://localhost
APP_FAKER_LOCALE=es_ES
# Modo mantenimiento: file (fichero) o cache.
APP_MAINTENANCE_DRIVER=file
# Claves anteriores para descifrar datos si se rota APP_KEY (separadas por comas).
APP_PREVIOUS_KEYS=
# Proxies de confianza delante de la app; * si el proxy es propio.
TRUSTED_PROXIES=*

# Responsable legal (privacidad y condiciones)
# [PROD] Nombre de la empresa o persona responsable.
LEGAL_CONTROLLER_NAME=
# [PROD] Correo de contacto legal.
LEGAL_CONTROLLER_EMAIL=

# Base de datos
# [PROD] Conexión de Laravel (pgsql en producción).
DB_CONNECTION=pgsql
# [PROD] Servidor de la base de datos.
DB_HOST=127.0.0.1
# [PROD] Puerto de la base de datos.
DB_PORT=5432
# [PROD] Nombre de la base de datos.
DB_DATABASE=garageos
# [PROD] Usuario de la base de datos.
DB_USERNAME=
# [PROD] Contraseña de la base de datos.
DB_PASSWORD=
# URL completa de conexión; si se rellena manda sobre DB_HOST, DB_PORT, etc.
DB_URL=
# Carpeta de pg_dump para las copias de seguridad (opcional).
PG_DUMP_DIR=

# Sesión
# Dónde se guardan las sesiones (database, file, cookie...).
SESSION_DRIVER=database
# Minutos que dura la sesión.
SESSION_LIFETIME=120
# Cifrar el contenido de la cookie de sesión.
SESSION_ENCRYPT=false
# [PROD] true: la cookie de sesión solo viaja por https.
SESSION_SECURE_COOKIE=false
SESSION_DOMAIN=null
SESSION_PATH=/

# Caché y cola
# Almacén de caché (database, file...).
CACHE_STORE=database
# [PROD] Dónde se encolan los trabajos; en producción no puede ser sync. Hace falta un worker: php artisan queue:work.
QUEUE_CONNECTION=database
# Dónde se guardan los trabajos fallidos (database-uuids por defecto).
QUEUE_FAILED_DRIVER=

# Almacenamiento
# Disco por defecto para los archivos subidos (local o public).
FILESYSTEM_DISK=local
# Solo si se usa un disco S3/Amazon para archivos o copias.
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_ENDPOINT=
AWS_URL=
AWS_USE_PATH_STYLE_ENDPOINT=false

# Registro de errores
# Dónde se escriben los logs (stack, single, daily...).
LOG_CHANNEL=stack
# Detalle de los logs: debug en local, warning o error en producción.
LOG_LEVEL=debug

# Correo (Brevo por SMTP)
# [PROD] Envío real de correo; log no sirve en producción.
MAIL_MAILER=log
# [PROD] Servidor SMTP de salida.
MAIL_HOST=127.0.0.1
# [PROD] Puerto SMTP del servidor de salida.
MAIL_PORT=2525
# [PROD] Usuario SMTP.
MAIL_USERNAME=null
# [PROD] Contraseña SMTP.
MAIL_PASSWORD=null
# Segundos máximos para conectar y leer del servidor SMTP (por defecto 10).
MAIL_TIMEOUT=10
# [PROD] Remitente de los correos que envía la app.
MAIL_FROM_ADDRESS="hola@garageos.com"
MAIL_FROM_NAME="${APP_NAME}"
MAIL_SCHEME=null

# Alta del superadministrador (seeder inicial)
# Correo del superadministrador que crea el seeder.
SUPERADMIN_EMAIL=
# Contraseña del superadministrador; si falta se genera una aleatoria.
SUPERADMIN_PASSWORD=

# Matrícula y bastidor (servicio externo de datos de vehículos)
# Proveedor activo: apivehiculo o null para desactivar la consulta externa.
VEHICLE_LOOKUP_DRIVER=
# Clave de APIVehiculo.
APIVEHICULO_API_KEY=
APIVEHICULO_BASE_URL=https://api.apivehiculo.com/v1
# Consultas diarias por usuario.
APIVEHICULO_DAILY_LIMIT_PER_USER=5
# Consultas diarias en total.
APIVEHICULO_DAILY_LIMIT=30

# Lectura con IA de documentos y asistente (OpenRouter y DeepSeek)
# [PROD] Clave de OpenRouter (primera opción, modelos gratuitos).
DOC_AI_OPENROUTER_KEY=
# auto para descubrir modelos gratuitos con imagen, o lista separada por comas.
DOC_AI_OPENROUTER_MODELS=auto
# Máximo de modelos gratuitos que se prueban por lectura.
DOC_AI_OPENROUTER_MAX_MODELS=4
OPENROUTER_BASE_URL=https://openrouter.ai/api/v1
# [PROD] Respaldo DeepSeek; hace falta esta clave o DEEPSEEK_KEY_FILE.
DEEPSEEK_API_KEY=
# Fichero JSON {"deepseek": "..."} con la clave, alternativa a DEEPSEEK_API_KEY.
DEEPSEEK_KEY_FILE=
# Clave de DeepSeek solo para el respaldo de lectura de documentos.
DOC_FALLBACK_DEEPSEEK=
DEEPSEEK_BASE_URL=https://api.deepseek.com
DEEPSEEK_MODEL=deepseek-flash
# Segundos máximos de espera de DeepSeek.
DEEPSEEK_TIMEOUT=30
# Tope de lecturas diarias con DeepSeek (0 = sin tope).
DEEPSEEK_DAILY_LIMIT=20
# Tope de tokens de cada respuesta del asistente.
ASSISTANT_MAX_TOKENS=512
# Lecturas de documentos con IA al día por usuario.
DOC_AI_DAILY_LIMIT_PER_USER=20
# Lecturas de documentos con IA al día en total.
DOC_AI_DAILY_LIMIT=60
# Correo que recibe los avisos internos de la IA (fallos, tope diario).
ADMIN_EMAIL=

# Reseñas de Google (opcional)
# Clave de Google Places para ver reseñas de talleres.
GOOGLE_PLACES_API_KEY=
# Consultas diarias a Google Places.
GOOGLE_PLACES_DAILY_LIMIT=30

# Pagos y suscripciones (aparcado)
# Clave secreta de Stripe.
STRIPE_SECRET=
# Clave publicable de Stripe.
STRIPE_PUBLISHABLE_KEY=
# Identificador de la plataforma Stripe Connect.
STRIPE_CLIENT_ID=
# Secreto para firmar los avisos (webhooks) de Stripe.
STRIPE_WEBHOOK_SECRET=
# Secreto para firmar los avisos (webhooks) de suscripciones (Cashier), separado del de cobros.
STRIPE_SUBSCRIPTION_WEBHOOK_SECRET=
# Precio de Stripe del plan Pro.
STRIPE_PRICE_PRO=
# Precio de Stripe del plan Importador.
STRIPE_PRICE_IMPORTER=

# Compraventa e importación (aparcados; se conservan tal cual)
# Clave del servicio de tasación de coches.net.
SERVICES_COCHESNET_KEY=
# Token de Apify para leer anuncios de Mobile.de.
APIFY_API_TOKEN=
# Actor de Apify que se usa por defecto.
APIFY_ACTOR_ID=
# Segundos máximos de espera de Apify.
APIFY_TIMEOUT=90
# Modo de scraping: conservative, balanced o aggressive.
SCRAPE_MODE=conservative
# Fallos seguidos de un dominio antes de bloquearlo.
SCRAPE_CB_THRESHOLD=3
# Segundos de bloqueo del dominio tras los fallos.
SCRAPE_CB_COOLDOWN=1800
# Espera máxima entre reintentos al mismo dominio, en segundos.
SCRAPE_CB_MAX_BACKOFF=7200
# Peticiones por minuto al mismo dominio.
SCRAPE_RATE_PER_MIN=4
# Pausa mínima entre peticiones al mismo dominio, en segundos.
SCRAPE_JITTER_MIN=1
# Pausa máxima entre peticiones al mismo dominio, en segundos.
SCRAPE_JITTER_MAX=4
# Segundos de espera cuando el dominio limita las peticiones.
SCRAPE_RL_COOLDOWN=60
# Segundos que se guarda una página leída correctamente.
SCRAPE_CACHE_SUCCESS=86400
# Segundos que se recuerda un fallo para no repetirlo.
SCRAPE_CACHE_FAILURE=1800

# Errores (Sentry, opcional)
# DSN de Sentry; si falta no se envían errores.
SENTRY_LARAVEL_DSN=
# Porcentaje de peticiones que se miden para rendimiento (0 a 1).
SENTRY_TRACES_SAMPLE_RATE=0.05
# Porcentaje de perfiles de rendimiento (0 a 1).
SENTRY_PROFILES_SAMPLE_RATE=0

# Límites anti-abuso
# Altas por minuto desde la misma IP.
LIMIT_REGISTER_PER_MINUTE=5
# Mensajes de contacto por minuto y usuario.
LIMIT_CONTACT_PER_MINUTE=10
# Presupuestos por minuto y usuario.
LIMIT_QUOTES_PER_MINUTE=10
# Denuncias por minuto y usuario.
LIMIT_REPORTS_PER_MINUTE=10
# Comentarios por minuto y usuario.
LIMIT_COMMENTS_PER_MINUTE=10
# Mensajes privados por minuto y usuario.
LIMIT_MESSAGES_PER_MINUTE=20
# Subidas por minuto y usuario.
LIMIT_UPLOADS_PER_MINUTE=20
# Subidas al día por usuario.
LIMIT_UPLOADS_PER_DAY=200
# Preguntas al asistente por minuto.
LIMIT_ASSISTANT_PER_MINUTE=15
# Preguntas al asistente al día por usuario.
LIMIT_ASSISTANT_DAILY_PER_USER=30
# Preguntas al asistente al día en total.
LIMIT_ASSISTANT_DAILY_GLOBAL=300

# Conservación de datos (días que se guarda cada cosa antes de borrarla)
# Días que se guardan los registros de seguridad.
RETENTION_SECURITY_LOGS_DAYS=30
# Días que se guardan las invitaciones caducadas.
RETENTION_EXPIRED_INVITATIONS_DAYS=7
# Días que se guardan las exportaciones de datos.
RETENTION_EXPORTS_DAYS=1
# Días que se guardan las lecturas de IA.
RETENTION_AI_READINGS_DAYS=7
# Días que se guardan los ficheros temporales.
RETENTION_TEMP_FILES_DAYS=1
# Días que se guardan las conversaciones con el asistente.
RETENTION_AI_CHAT_DAYS=90

# Copias de seguridad
# [PROD] Discos donde se guardan las copias, separados por comas; hace falta uno externo al servidor.
BACKUP_DISKS=local
# Correo que avisa si una copia falla; si falta se usa MAIL_FROM_ADDRESS.
BACKUP_NOTIFICATIONS_EMAIL=
# Contraseña para cifrar el archivo de la copia.
BACKUP_ARCHIVE_PASSWORD=

# Avisos en el móvil (Web Push, opcional; sin Firebase)
# Las genera `php artisan webpush:claves` y se ponen en el .env de Forge; nunca en el repositorio.
VAPID_PUBLIC_KEY=
VAPID_PRIVATE_KEY=
# Quién firma los avisos ante el servicio de push (correo o dirección web).
VAPID_SUBJECT=
```
