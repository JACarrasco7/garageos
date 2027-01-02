# Registro de cambios

Actualizado: 02/01/2027. Se apunta lo que cambia en la app y en la documentación. Las entradas nuevas van arriba.

## 02/01/2027

- **Avisos de copias, kilómetros y CO₂ (G32):** el aviso de configuración de copias en producción sale como mucho una vez al día y, si la caché no está disponible (instalación nueva), la app arranca igual; al pulsar «Volver» en la confirmación de kilómetros se limpia el mensaje en rojo bajo el campo, mientras que los demás errores de km siguen saliendo; las emisiones se escriben como «CO₂» en la ficha y en los avisos de validación.
- **Apuntar sin conexión (G33):** kilómetros, gastos y trabajos se pueden apuntar sin cobertura desde la app abierta o desde la página sin conexión (que deja elegir entre los coches guardados la última vez, solo con id, nombre y matrícula). Se guardan en el móvil y se envían solos al volver la red o al abrir la app con sesión, por las mismas rutas y permisos. Si el servidor rechaza uno queda marcado con el motivo para corregirlo o descartarlo, sin reintentos en bucle; los avisos de kilómetros que piden confirmación se confirman a mano. Cada apunte lleva un identificador propio y el servidor lo recuerda también en base de datos (tabla `idempotency_records`), así que no se duplica aunque se corte la respuesta. La cola y la lista de coches van por usuario y, al cerrar sesión con pendientes, se pregunta antes de borrarlas. El servicio de fondo cachea la página sin conexión nueva y sube la versión de caché.
- **Auditoría de coche, ITV, avisos, compartir y móvil (G23):** repaso en [AUDITORIA-COCHE.md](AUDITORIA-COCHE.md). Casi todo estaba resuelto; se arreglan tres restos: la página pública del importador ya carga con el importador y sus ofertas aceptadas (le faltaba el middleware `web`), los coches desactivados ya no cuentan para el tope cuando está activado y el botón «Poner a la venta» se oculta mientras Mercado esté apagado.
- **Integración continua con PostgreSQL:** `.github/workflows/ci.yml` añade el job `pruebas-postgres`, que levanta PostgreSQL 16 como servicio, ejecuta `php artisan migrate --force` desde una base vacía y pasa toda la suite de PHP contra ella; el job `pruebas` con SQLite se mantiene. Además se ha pasado la suite completa contra una base PostgreSQL de pruebas en local y se han comprobado las búsquedas con `LIKE` (mayúsculas y tildes) en ambos motores.
- **Avisos en el móvil (Web Push estándar, sin Firebase):** interruptor «Avisos en este dispositivo» y botón «Enviar prueba» en Perfil > Avisos; funciona con varios dispositivos por usuario, borra solo las suscripciones caducadas (404/410), texto sin matrícula ni datos privados y, al tocar el aviso, abre la pantalla que toca. Va por cola con reintentos y un fallo no rompe nada. Si faltan `VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY`, el interruptor no aparece; se generan con `php artisan webpush:claves` y se ponen en Forge. Se retiran Firebase, FCM y `@capacitor/push-notifications`.
- **Segundo paso (TOTP) opcional para todos:** QR generado en el servidor, códigos de recuperación de un solo uso con hash, secreto cifrado, límite de intentos, contraseña para activarlo o quitarlo y aviso fijo para superadmin y moderadores. Recuperación por servidor: `php artisan two-factor:quitar correo@ejemplo.com`. Nadie queda fuera al desplegar.
- **Privacidad:** las suscripciones a los avisos del móvil se exportan (`dispositivos-avisos.csv`) y se borran con la cuenta.

## 01/01/2027

- **Baja de correos segura:** abrir el enlace firmado de baja ya no da de baja; solo el botón «Dejar de recibirlos» (POST firmado) cambia la preferencia.
- **Reintentos de correo:** los correos fallidos se reintentan tres veces con espera creciente y el fallo se apunta al agotar los intentos, sin romper la acción que los originó.
- **Enlace del taller:** solo deja confirmar o rechazar trabajos pendientes; uno ya confirmado o rechazado no se cambia desde el correo.
- **Barrido de rutas:** la prueba de todas las rutas GET comprueba también que la pantalla Inertia que se pide existe.
- **Pruebas:** el comando de pruebas JS recoge todos los archivos de `tests/js`; nueva forma de pasar toda la batería contra PostgreSQL de pruebas (`scripts\probar-postgres.ps1`, ver [POSTGRESQL.md](../setup/POSTGRESQL.md)).
- **Fallos que solo salían en PostgreSQL:** borrar la cuenta fallaba en producción al intentar borrar de tablas sin `user_id` (`provider_availability` y `provider_services`); la búsqueda por cercanía de anuncios y talleres fallaba si no había PostGIS. Ambos corregidos y cubiertos al pasar la batería contra PostgreSQL.
- **Documentación:** el manual y la página «Ayuda» tienen apartado de ITV y explican cómo sale la matrícula en el enlace; las copias de seguridad ya no se dan por probadas en producción; el responsable de datos y la medición aparecen como hechos; las preguntas aclaran que los documentos se pueden compartir con permiso; el despliegue tiene lista de comprobación con casillas tras cada subida.
- **PostgreSQL:** la batería completa pasa contra PostgreSQL local con `scripts\probar-postgres.ps1` (1070 pruebas); no ha hecho falta arreglar ningún fallo nuevo propio de PostgreSQL.
- **Integración continua:** `.github/workflows/ci.yml` ejecuta Pint, las pruebas de PHP, `npm test` y `npm run build` en `master` y en cambios propuestos, sin desplegar ni usar secretos; se retira el antiguo `deploy.yml` de Render.
- **Copias:** comprobadas la configuración y la programación (`backup:run`, `backup:clean` y `backup:monitor`); `backup:run` local genera, verifica y copia el zip; `scripts/probar-copia.php` restaura una copia local `.dump` o `.zip` en una base vacía y comprueba tablas y usuarios, con prueba automática (`tests/Feature/ProbarCopiaTest.php`); pasos exactos en [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md).
- **Documentación antigua:** los documentos antiguos se han movido a `docs/archivo/`; `docs/README.md` apunta a su nueva ubicación y las referencias de `PROYECTO.md`, `DESIGN-SYSTEM.md` y `MODULAR.md` se han actualizado. Seguridad, ficha, decisiones, despliegue, privacidad y mantenimiento reflejan el estado de copias, medición, responsable de datos y CI.

## 30/12/2026

- **A7 — Documentación, soporte y marketing:** creados los documentos de `docs/proyecto/` (ficha, despliegue, seguridad e incidentes, privacidad, manual, preguntas, mantenimiento, decisiones, marca, lanzamiento y temas de foro); `docs/README.md` con índice de vigente/antiguo; README de la raíz más corto y actualizado; página «Ayuda» con el mismo manual y las 10 preguntas; pruebas de enlaces internos y de la página de Ayuda.
- **Comunidad:** plan de comunidad con foco en «mis coches» y compartir; tanda 9 de compartir con permisos en marcha. Comprar/vender e importar quedan aparcados. Fuente: `docs/PLAN-COMUNIDAD.md`.
- **Seguridad y privacidad:** ficheros privados, topes, CSP, copias y conservación; pruebas de acceso cruzado, ficheros privados, cabeceras, registros, retención y mapa de datos personales. Fuente: commit `b2b9ae8` y `tests/Feature/Security/`.
- **Lector de documentos:** lectura con OpenRouter y DeepSeek, permiso del usuario y comprobación de campos. Fuente: commit `36f860a` y `tests/Feature/Modules/Documents/`.

## 29/12/2026

- Tandas 7 y 8/8b integradas: verificación de correo, matrícula y bastidor, alta por años y asistente; 671 pruebas y 101 pantallas sin error según `V1.md`. Sin probar en pantalla el asistente de alta, el registro y el móvil.
- Compilación completa sin errores de tipos tras cerrar las copias antiguas. Fuente: `V1.md`.

## 28/12/2026

- GarageOS 1.0: probado a mano crear cuenta, alta de coche, apuntar trabajo con factura, historial, gastos, documentos, plan de mantenimiento, avisos, kilómetros, enlace para compradores, rutas, quedadas, club, foro, actividad, buscador, seguir a gente, talleres, presupuesto, importación, calculadora y ayuda. Fuente: `V1.md`.

## 27/12/2026

- Lista de tareas que solo puede hacer el dueño (seguridad, cuentas, legal, pruebas en móvil). Fuente: `LO-QUE-TIENES-QUE-HACER.md` (documento pegado al encargo).

## Cómo añadir una entrada

1. Escribe la fecha al principio.
2. Resume qué cambia para el usuario o para quien mantiene la web, en una o dos líneas.
3. Si es una decisión, apúntala también en [DECISIONES.md](DECISIONES.md).
4. Si cambia un texto de uso, cámbialo a la vez en [MANUAL.md](MANUAL.md) o [PREGUNTAS.md](PREGUNTAS.md) y en la página «Ayuda».
