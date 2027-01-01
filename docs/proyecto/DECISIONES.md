# Decisiones

Actualizado: 30/12/2026. Aquí se apuntan las decisiones tomadas y las que quedan pendientes. Lo que no está anotado no se da por decidido.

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

## Decisiones pendientes

| Tema | Qué falta | Estado |
|---|---|---|
| Precio y planes | Precio, prueba gratis y si se abre gratis mientras no haya cobro. | [por decidir] |
| Marca | Nombre definitivo, logotipo, dominio, perfiles en redes y permiso para usar fotos y casos. | [por decidir] |
| Etapa 1 | 3 a 5 entrevistas reales y resultado esperado con número validado. | [por decidir] |
| Etapa 2 | Fecha de lanzamiento, horas por semana y condición de parada. | [por decidir] |
| Legal y privacidad | El responsable del tratamiento y su correo (`LEGAL_CONTROLLER_NAME`, `LEGAL_CONTROLLER_EMAIL`) están decididos y configurados en el servidor; faltan la revisión por un profesional y si se pide consentimiento para DeepSeek o se cambia a un proveedor europeo. | [por decidir] revisión profesional |
| Incidentes | Nombre, contacto y quién decide en cada tipo de incidente. | [por decidir] |
| Marketing | Canal definitivo (se propone grupos de aficionados y vídeo corto), lista de los primeros 10 y mensajes. Nada enviado todavía. | [por decidir] |
| Copias | Disco externo para `BACKUP_DISKS`, quién hace la prueba de restauración en producción y presupuesto mensual. | [por decidir] |
| Dependencias | Saltos mayores pendientes (`laravel/cashier` 16, `zod` 4, `i18next` 27) y cuándo se hacen. | [por decidir] |
| Despliegue | Qué hacer con `.github/workflows/deploy.yml` y `supervisord.conf` antiguos. | [por decidir] |
| Medición | Embudo semanal ya hecho sin cookies (visitas, altas, coches, trabajos, enlaces y canales). Falta decidir cómo medir la vuelta al mes. | [por decidir] vuelta al mes |
| Foro | Revisar y publicar los temas de [TEMAS-FORO.md](TEMAS-FORO.md) solo con respuestas comprobadas. | [por decidir] |
| Pruebas manuales | Pasar a mano la lista pendiente de [FICHA.md](FICHA.md), incluido el móvil. | [por decidir] |
