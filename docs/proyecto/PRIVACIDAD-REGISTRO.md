# Registro de tratamientos de datos personales

Actualizado: 01/01/2027.

> **Pendiente de revisión por un profesional.** Las bases legales y los plazos son propuestas para que las revise una persona especializada. No es un documento legal definitivo. El responsable del tratamiento y su correo de contacto ya están decididos y se leen de `LEGAL_CONTROLLER_NAME` y `LEGAL_CONTROLLER_EMAIL` (`config/app.php`); se configuran en el servidor y no se guardan en el repositorio. Las páginas legales muestran «Pendiente» solo si faltan en el servidor; desde el repositorio no se pueden ver sus valores.

## Registro de tratamientos

| Dato o tratamiento | Finalidad | Base legal propuesta | Plazo | Proveedor | Dónde |
|---|---|---|---|---|---|
| Cuenta: nombre, correo, contraseña cifrada, fecha de alta y verificación | Crear y entrar en la cuenta, verificar el correo y atender avisos de seguridad | Ejecución del contrato (art. 6.1.b RGPD) | Mientras la cuenta esté activa; se borra al eliminar la cuenta | Propio (servidor de Laravel Forge) y Brevo para correos | Tabla `users`; pantalla «Configuración» |
| Coches: matrícula, bastidor, marca, modelo, año, motor, combustible, kilómetros, fotos y notas | Guardar el historial del coche y compartirlo si el dueño lo decide | Ejecución del contrato | Mientras la cuenta o el coche estén activos; se borra con el coche o la cuenta | Propio (Forge) | Ficha del coche, `vehicles` y fotos |
| Mantenimiento y facturas: trabajos, fechas, kilómetros, coste, fotos de trabajos, facturas y documentos | Llevar el historial, gastos y documentos del coche | Ejecución del contrato | Mientras la cuenta esté activa; se borra con el coche o la cuenta | Propio (Forge); si se lee con IA, OpenRouter y DeepSeek | Fichas de mantenimiento y documentos; `storage/app/private` |
| Averías | Apuntar averías abiertas y su historial | Ejecución del contrato | Mientras la cuenta esté activa | Propio (Forge) | Coche y `vehicle_issues` |
| Avisos y plan de mantenimiento | Calcular y recordar vencimientos e ITV | Ejecución del contrato | Mientras la cuenta esté activa | Propio (Forge); correo por Brevo | Avisos, reglas y notificaciones |
| Kilómetros y gastos | Historial de kilometraje y gastos del coche | Ejecución del contrato | Mientras la cuenta esté activa | Propio (Forge) | Ficha del coche y gastos |
| Compartir un coche: invitaciones, permisos, enlaces y traspasos; facturas y documentos si el dueño los marca | Enseñar el historial a un comprador o compartirlo con alguien de casa | Ejecución del contrato y consentimiento del dueño al crear el enlace o la invitación | Invitaciones y traspasos caducados: se borran 7 días después de caducar; enlaces mientras el dueño los tenga | Propio (Forge) | `vehicle_members`, `vehicle_transfers` y enlaces de compartir |
| Comunidad: perfil, club, foro, respuestas, comentarios, fotos, rutas, quedadas, mensajes, denuncias y seguimiento | Que los usuarios compartan contenido, hablen y se ayuden | Ejecución del contrato y consentimiento al publicar | Mientras la cuenta esté activa. Al borrarla, el contenido del foro se anonimiza (se queda sin nombre) y las fotos se borran; las denuncias se anonimizan | Propio (Forge) | Club, foro, rutas y quedadas; mapa técnico en `app/Support/PersonalDataMap.php` |
| Talleres y presupuestos: ficha del taller, reseñas, presupuestos, reclamaciones y trabajos confirmados | Poner en contacto a clientes y talleres y enseñar opiniones | Ejecución del contrato; el taller responde de los datos que publica | Mientras la cuenta esté activa. Al borrar la cuenta del taller, su perfil pasa a anónimo; los presupuestos y reseñas se borran | Propio (Forge); Google Places si el usuario pulsa «Ver reseñas de Google» | Talleres, presupuestos y reseñas |
| Anuncios y mercado: anuncios, fotos, favoritos y traspasos | Publicar y consultar anuncios de coches | Ejecución del contrato | Se borran con la cuenta o el anuncio | Propio (Forge) | Mercado y tablas de anuncios |
| Importación de vehículos: solicitudes, ofertas, documentos y cálculos | Gestionar la importación de un coche | Ejecución del contrato | Se borran con la cuenta o la solicitud | Propio (Forge) | Importación y tabla de solicitudes |
| Pagos y facturación: suscripciones, pagos, cuentas de cobro y facturas | Cobrar planes o servicios y cumplir obligaciones fiscales | Ejecución del contrato y obligación legal (art. 6.1.c RGPD) | [por decidir] plazo fiscal exacto; los pagos y cuentas de Stripe se conservan por obligación legal y fiscal aunque se borre la cuenta | Stripe y propio (Forge) | Suscripciones, pagos y facturas |
| Lectura con IA de facturas y documentos: foto o texto de la factura, ficha técnica o informe de ITV | Sacar los datos del documento para no escribirlos a mano | Consentimiento (art. 6.1.a RGPD); se pide permiso antes y se puede retirar en «Configuración» | La foto sin confirmar y los temporales se borran a los 7 días. El plazo en OpenRouter y DeepSeek hay que revisarlo en sus condiciones: [por decidir] y pendiente de revisión profesional | OpenRouter (primero) y DeepSeek (China) si falla; el permiso de circulación no se lee con IA | `storage/app/private`, tabla `users` (fecha del permiso) y proveedores de IA |
| Asistente: mensajes escritos al asistente | Responder dudas dentro de la app | Consentimiento o ejecución del contrato [por decidir] | 90 días | Mistral AI (si está configurado) | Tabla `ai_chat_messages` |
| Matrícula y bastidor: matrícula o bastidor consultados | Rellenar los datos del coche | Ejecución del contrato; la consulta se hace al pulsar «Rellenar datos» | La consulta no se guarda más allá del dato que pides; las condiciones del proveedor [por decidir] | APIVehiculo | Formulario de alta o edición del coche |
| Mapas y rutas: dirección IP y zona del mapa, y puntos de la ruta | Cargar mapas de talleres y rutas | Ejecución del contrato | Mientras se usa la pantalla; el proveedor puede guardar registros según sus condiciones [por decidir] | OpenStreetMap y el servicio de rutas que se elija | Pantallas de mapas y rutas |
| Reseñas de Google: IP del navegador y fotos de autores | Enseñar reseñas de un taller si el usuario lo pide | Consentimiento al pulsar «Ver reseñas de Google» | Según las condiciones de Google [por decidir] | Google | Ficha del taller |
| Registros de seguridad y actividad: id de usuario, IP, fecha, tipo de evento | Investigar accesos indebidos y proteger la cuenta | Interés legítimo en la seguridad (art. 6.1.f RGPD) [por revisar] | 30 días. Los registros de seguridad se guardan en `storage/logs/seguridad-*.log`; los de actividad en `activity_logs` | Propio (Forge) | `storage/logs` y tabla `activity_logs` |
| Copias de seguridad: base de datos, documentos y fotos | Poder recuperar la web si hay un fallo o pérdida | Interés legítimo y obligación de seguridad [por revisar] | 7 días todas, 16 días diarias, 8 semanas semanales, 4 meses mensuales y 2 años anuales; máximo 5.000 MB | Disco que se configure en `BACKUP_DISKS` [por decidir], hoy local | Copias cifradas si se configura `BACKUP_ARCHIVE_PASSWORD`; recuperación en [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md) |
| Exportaciones y temporales: ZIP con datos y ficheros, fotos temporales | Que el usuario se lleve sus datos y que la app funcione | Ejecución del contrato | Exportaciones y temporales: 1 día; fotos de factura sin confirmar: 7 días | Propio (Forge) | `storage/app/private/exports`, `temp` e `invoices` |
| Errores (Sentry, si está configurado) | Detectar y corregir fallos | Interés legítimo [por revisar] | Según el plan de Sentry [por decidir] | Sentry | Sentry; no envía contraseña ni cuerpo de la petición |
| Avisos en el móvil (Web Push estándar, sin Firebase) | Enviar notificaciones al móvil | Permiso del navegador al activar el interruptor y consentimiento del usuario | Mientras el dispositivo esté apuntado; se borra al desactivarlo o borrar la cuenta | Servicio de push del propio navegador (FCM para Chrome, Mozilla para Firefox, Apple para Safari) | Suscripción del dispositivo (endpoint, claves y navegador); no se envía matrícula ni datos privados |

Notas:

- El mapa técnico de tablas con `user_id` y qué se hace con cada una al exportar o borrar está en `app/Support/PersonalDataMap.php`. Una prueba falla si aparece una tabla nueva con `user_id` sin tratar (`tests/Feature/Security/PrivacyCoverageTest.php`).
- Los plazos de conservación configurables están en `config/retention.php` y se aplican con `php artisan privacy:purge` todos los días a las 03:30.
- El contenido del foro escrito por un usuario se queda sin su nombre al borrar la cuenta; las fotos que subió se borran. [por decidir] si se quiere otro criterio.

## Cómo atender los derechos de una persona

Derechos: acceso, rectificación, supresión, oposición, limitación y portabilidad. Se atienden en un máximo de **un mes** desde que se recibe la petición. Si es muy compleja, se puede ampliar dos meses más avisando dentro del primer mes. Es gratis.

1. **Recibir la petición.** Por el correo de contacto legal (`LEGAL_CONTROLLER_EMAIL`) o por el formulario de contacto. Si falta el correo legal configurado, [por decidir] el canal.
2. **Comprobar quién es.** Pedir que escriba desde el correo de su cuenta o que inicie sesión. No pedir más datos de los necesarios.
3. **Registrar la petición.** Anotar fecha de entrada, tipo de derecho, canal y plazo. [por decidir] dónde se lleva este registro.
4. **Atender según el derecho:**
   - **Acceso y portabilidad:** el usuario puede descargar su copia en «Configuración» → «Mis datos» → «Exportar datos» (ZIP con tablas CSV y ficheros). Si no puede entrar, prepararla y entregarla por un enlace temporal.
   - **Rectificación:** pedir que corrija el dato en su cuenta o corregirlo con su permiso.
   - **Supresión:** en «Configuración» → «Mis datos» → «Eliminar cuenta». Se borran coches, documentos, fotos y datos de la cuenta; los pagos y cuentas de Stripe se conservan por obligación legal y fiscal; el contenido del foro queda sin nombre.
   - **Oposición o limitación:** [por decidir] cómo se aplica en cada caso; consultar con el profesional antes de responder.
5. **Responder por escrito** dentro del mes, con lo hecho o el motivo por el que no se hace. Guardar copia de la respuesta.
6. **Si no se contesta en plazo o la persona no está conforme:** puede reclamar ante la Agencia Española de Protección de Datos (AEPD). Decírselo en la respuesta.
7. **Apuntar el cierre** y revisar si la petición obliga a cambiar algún texto o proceso.

## Pendiente de revisión por un profesional

- Bases legales de cada tratamiento, en especial registros de seguridad, copias, asistente y reseñas de Google.
- Plazos de conservación fiscales y de pagos.
- Contrato con proveedores que tratan datos (Forge, Brevo, OpenRouter, DeepSeek, APIVehiculo, Stripe, Sentry, Google y el servicio de rutas).
- Texto de privacidad y condiciones de uso.
- Necesidad de pedir consentimiento para enviar facturas a DeepSeek (China) o cambiar a un proveedor europeo.
- El responsable del tratamiento y su correo de contacto ya están decididos y configurados en el servidor (`LEGAL_CONTROLLER_NAME` y `LEGAL_CONTROLLER_EMAIL`); aquí solo queda que el profesional revise que los datos del responsable que salen en las páginas legales son correctos.
