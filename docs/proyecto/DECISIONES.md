# Decisiones

Actualizado: 01/01/2027. Aquí se apuntan las decisiones tomadas y las que quedan pendientes. Lo que no está anotado no se da por decidido.

## Decisiones tomadas

| Fecha | Decisión | Fuente o motivo |
|---|---|---|
| 2026 | Tecnología: Laravel 13, Inertia 3, Vue 3.5, Tailwind 4, shadcn-vue, PostgreSQL, Pest y Vite. | `composer.json`, `package.json` y `docs/architecture/STACK.md`. |
| 2026 | Código en GitHub privado `JACarrasco7/garageos`, rama `master`. | `docs/PROYECTO.md`. |
| 2026 | Publicación en Laravel Forge, https://garaje-os.on-forge.com, con PostgreSQL y despliegue al subir a `master`. | `docs/PROYECTO.md`. |
| 2026 | Correo por Brevo; matrícula y bastidor por APIVehiculo; lectura de documentos y facturas con OpenRouter y DeepSeek. | `docs/PROYECTO.md`, `config/services.php` y prueba de privacidad. |
| 2026 | Documentos y fotos privadas en disco privado, con descarga solo para el dueño o quien tenga permiso. | `tests/Feature/Security/PrivateFilesTest.php`. |
| 2026 | Ficheros subidos con límites de tipo y tamaño, cabeceras de seguridad y freno a intentos. | `tests/Feature/Security/SecurityHeadersTest.php` y `RateLimitTest.php`. |
| 2026 | Exportar los datos en ZIP y borrar la cuenta con sus coches y ficheros. | `tests/Feature/Security/PrivacyCoverageTest.php`. |
| 2026 | El foro se puede leer sin cuenta; para escribir hace falta cuenta verificada. | `routes` de Community y `tests/Feature/Modules/Community/ForumPublicTest.php`. |
| 2026 | El 30/12/2026 se pidió foco en «mis coches» y comunidad; comprar/vender e importar quedan aparcados sin borrar. | `docs/PLAN-COMUNIDAD.md` (documento pegado al encargo). |
| 2026 | A7: los documentos de proyecto viven en `docs/proyecto/`; `docs/README.md` clasifica lo vigente y lo antiguo sin borrar; el README de la raíz es corto; la página «Ayuda» muestra el manual y las 10 preguntas. | Este encargo. |
| 01/01/2027 | Responsable del tratamiento y correo de contacto decididos y configurados en el servidor (`LEGAL_CONTROLLER_NAME`, `LEGAL_CONTROLLER_EMAIL`); las páginas legales los leen de `config/app.php`. | `config/app.php` y [PRIVACIDAD-REGISTRO.md](PRIVACIDAD-REGISTRO.md). |
| 01/01/2027 | Medición propia sin cookies hecha: `app/Support/Analytics.php` y tabla `daily_events`, con embudo semanal en el panel de administrador. Falta decidir cómo medir la vuelta al mes. | `app/Support/Analytics.php` y [FICHA.md](FICHA.md). |
| 01/01/2027 | La integración continua de GitHub (`.github/workflows/ci.yml`) ejecuta Pint, las pruebas de PHP, `npm test` y `npm run build` en `master` (y en cambios propuestos), sin desplegar ni usar secretos. Se retira el antiguo `deploy.yml` de Render. | `.github/workflows/ci.yml` y [DESPLIEGUE.md](DESPLIEGUE.md). |
| 01/01/2027 | Los documentos antiguos se guardan en `docs/archivo/` y los vigentes en su carpeta; `docs/README.md` marca cada uno como vigente o antiguo. | `docs/README.md`. |
| 01/01/2027 | Las copias locales se prueban restaurándolas en una base vacía con `scripts/probar-copia.php` (`.dump` de `app:migrate-local` o `.zip` de `backup:run`) y comprobando tablas y usuarios; los pasos para recuperar están en `docs/setup/RESTAURAR-COPIA.md`. | `tests/Feature/ProbarCopiaTest.php` y [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md). |
| 02/01/2027 | Avisos en el móvil con **Web Push estándar (VAPID)** y una implementación propia de cifrado `aes128gcm` (RFC 8291) y firma JWT sobre OpenSSL, sin añadir ninguna librería PHP. Motivo: las librerías de Web Push mantenidas son pocas y escriben PDF/archivos; OpenSSL ya va con PHP y `minishlink/web-push` es la alternativa oficial pero obliga a una dependencia nueva sin actualizar. En el navegador usa el `public/sw.js` que ya existía. Se retira Firebase/FCM (`kreait/firebase-php`, `@capacitor/push-notifications`, `useFcm`, `FirebaseServiceProvider`). Las claves VAPID se generan con `php artisan webpush:claves` y se ponen en Forge. | `app/Modules/Alerts/Support/WebPush.php`, `WebPushVapid.php`, `tests/Unit/Modules/Alerts/SendPushJobTest.php`. |
| 02/01/2027 | Segundo paso (TOTP RFC 6238) **opcional para todos** y recomendado con aviso fijo para superadmin y moderadores. Implementación propia (HMAC-SHA1 con OpenSSL) sin librería nueva; el secreto va cifrado con la clave de la app, los códigos de recuperación con hash (se gastan al usarse), 5 intentos fallidos bloquean 5 minutos, y se pide contraseña para activarlo o quitarlo. Recuperación en el servidor: `php artisan two-factor:quitar correo@ejemplo.com`. | [SEGURIDAD-E-INCIDENTES.md](SEGURIDAD-E-INCIDENTES.md), `tests/Feature/Modules/Identity/TwoFactorTest.php`. |

## Decisiones pendientes

| Tema | Qué falta | Estado |
|---|---|---|
| Precio y planes | Precio, prueba gratis y si se abre gratis mientras no haya cobro. | [por decidir] |
| Marca | Nombre definitivo, logotipo, dominio, perfiles en redes y permiso para usar fotos y casos. | [por decidir] |
| Etapa 1 | 3 a 5 entrevistas reales y resultado esperado con número validado. | [por decidir] |
| Etapa 2 | Fecha de lanzamiento, horas por semana y condición de parada. | [por decidir] |
| Legal y privacidad | Revisión de los textos por un profesional y decidir si se pide consentimiento para DeepSeek o se cambia a un proveedor europeo. El responsable del tratamiento ya está decidido. | [por decidir] revisión profesional |
| Incidentes | Nombre, contacto y quién decide en cada tipo de incidente. | [por decidir] |
| Marketing | Canal definitivo (se propone grupos de aficionados y vídeo corto), lista de los primeros 10 y mensajes. Nada enviado todavía. | [por decidir] |
| Copias | Disco externo para `BACKUP_DISKS`, quién hace la prueba de restauración en producción y presupuesto mensual. | [por decidir] |
| Dependencias | Saltos mayores pendientes (`laravel/cashier` 16, `zod` 4, `i18next` 27) y cuándo se hacen. | [por decidir] |
| Despliegue | Qué hacer con `supervisord.conf` antiguo (el workflow de GitHub ya se sustituyó por `.github/workflows/ci.yml`). | [por decidir] |
| Medición | El embudo semanal sin cookies ya está hecho (visitas, altas, coches, trabajos, enlaces y canales). Falta decidir cómo medir la vuelta al mes. | [por decidir] vuelta al mes |
| Foro | Revisar y publicar los temas de [TEMAS-FORO.md](TEMAS-FORO.md) solo con respuestas comprobadas. | [por decidir] |
| Pruebas manuales | Pasar a mano la lista pendiente de [FICHA.md](FICHA.md), incluido el móvil. | [por decidir] |
