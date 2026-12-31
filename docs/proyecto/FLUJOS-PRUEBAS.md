# Flujos y pruebas

Mapa de los flujos de GarageOS para saber qué está probado y qué hay que comprobar a mano.
Cada caso lleva su identificador `FL-xx-Eyy`, lo que debe pasar y el test que lo cubre
(o «a mano» si no se puede automatizar).

## Cómo leer esta tabla

- **Camino bueno**: lo que hace un usuario normal y debe funcionar.
- **Errores**: datos malos o acciones que deben rechazarse con un mensaje claro, nunca con un error 500.
- **Límites**: topes de plan, cantidad, tamaño o velocidad.
- **Permisos**: quién puede ver o tocar cada cosa.
- **Dos personas a la vez**: dos sesiones o envíos repetidos sin pisarse.
- **Servicio externo caído**: la pantalla sigue en pie y avisa cuando falla una API o la IA.

Las pruebas automáticas están en `tests/Feature` y `tests/Unit`. Se ejecutan con:

```bash
php artisan test tests/Feature/DoubleSubmitTest.php
php artisan test tests/Feature/RouteSweepTest.php
php artisan test tests/Feature/EdgeDataTest.php
php artisan test tests/Feature/PerformanceQueryTest.php
```

## Resumen por flujo

| Flujo | Casos | Prueba principal |
|---|---|---|
| FL-01 Cuenta y acceso | FL-01-E01 a E08 | `tests/Feature/Auth/*`, `tests/Feature/RolesTest.php` |
| FL-02 Alta de coche (3 vías) | FL-02-E01 a E10 | `tests/Feature/Modules/Vehicle/VehicleRegistrationTest.php`, `VehicleLookupTest.php`, `ApiVehiculoLookupTest.php`, `DocumentAiProvidersTest.php`, `DoubleSubmitTest.php` |
| FL-03 Mantenimiento y facturas | FL-03-E01 a E10 | `tests/Feature/Modules/Maintenance/*`, `ReadInvoiceTest.php`, `DoubleSubmitTest.php` |
| FL-04 Documentos y permiso de IA | FL-04-E01 a E08 | `tests/Feature/Modules/Documents/*`, `AiDocumentConsentTest.php`, `PrivateFilesTest.php` |
| FL-05 ITV | FL-05-E01 a E04 | `tests/Feature/AlertTest.php`, `tests/Feature/Modules/Alerts/VehicleAlertsTest.php` |
| FL-06 Avisos | FL-06-E01 a E06 | `tests/Feature/Modules/Alerts/*`, `tests/Unit/Modules/Alerts/SendPushJobTest.php` |
| FL-07 Compartir enlace e invitación | FL-07-E01 a E09 | `tests/Feature/Modules/Vehicle/SharePermissionsTest.php`, `SharedVehicleTest.php`, `ShareHistoryTest.php` |
| FL-08 Foro | FL-08-E01 a E09 | `tests/Feature/Modules/Community/CommunityTest.php`, `ForumPublicTest.php`, `CommentTest.php` |
| FL-09 Club | FL-09-E01 a E05 | `tests/Feature/Modules/Community/ClubTest.php`, `ModelPageTest.php` |
| FL-10 Talleres y presupuesto | FL-10-E01 a E10 | `tests/Feature/Modules/Maintenance/WorkshopSearchTest.php`, `WorkshopQuoteTest.php`, `WorkshopClaimTest.php`, `GoogleWorkshopReviewsTest.php` |
| FL-11 Rutas y quedadas | FL-11-E01 a E09 | `tests/Feature/Modules/Trips/TripsTest.php` |
| FL-12 Mensajes | FL-12-E01 a E05 | `tests/Feature/Modules/Marketplace/ListingTest.php`, `tests/Unit/Modules/Messaging/NewMessageNotificationTest.php` |
| FL-13 Borrar cuenta | FL-13-E01 a E06 | `tests/Feature/Modules/Identity/DeleteAccountTest.php`, `DataExportTest.php` |
| FL-14 Traspaso | FL-14-E01 a E08 | `tests/Feature/Modules/Vehicle/VehicleTransferTest.php` |
| FL-15 Moderación y bloqueo | FL-15-E01 a E06 | `tests/Feature/Modules/Community/CommunityTest.php`, `CommentTest.php`, `ClubTest.php`, `TripsTest.php`, `WorkshopSearchTest.php` |
| FL-16 Recorrido de todas las rutas | FL-16-E01 a E03 | `tests/Feature/RouteSweepTest.php`, `tests/Feature/RoutesIntegrityTest.php` |
| FL-17 Datos vacíos y raros | FL-17-E01 a E05 | `tests/Feature/EdgeDataTest.php` |
| FL-18 Rendimiento | FL-18-E01 a E06 | `tests/Feature/PerformanceQueryTest.php` |

---

## FL-01 Cuenta y acceso

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-01-E01 | Registro normal con correo nuevo | Se crea la cuenta, entra y le pide verificar el correo | `tests/Feature/Auth/RegistrationTest.php` |
| FL-01-E02 | Correo repetido o contraseña corta | Errores junto al campo, no crea cuenta | `RegistrationTest.php` |
| FL-01-E03 | Entrar y cerrar sesión | Entra en su panel y al salir vuelve a la portada | `AuthenticationTest.php` |
| FL-01-E04 | Sin verificar, entrar a una pantalla privada | Le lleva a «verifica tu correo» | `EmailVerificationTest.php` |
| FL-01-E05 | Sin verificar, publicar en foro, club, salidas o anuncios | No se guarda nada y le lleva a verificar | `EmailVerificationTest.php` *(nuevo)* |
| FL-01-E06 | Recuperar y cambiar contraseña | Enlace válido, contraseña nueva, entra con ella | `PasswordResetTest.php`, `PasswordUpdateTest.php` |
| FL-01-E07 | Demasiados intentos seguidos | Responde «demasiados intentos» (429), no bloquea la web | `tests/Feature/Security/RateLimitTest.php` |
| FL-01-E08 | Dos personas registrándose o entrando a la vez | Cada una tiene su sesión y sus datos | `AuthenticationTest.php` + a mano con dos navegadores |

Servicio externo caído: el correo de verificación/recuperación se envía por cola; si el correo falla, la cuenta no se pierde (a mano con el correo de pruebas).

## FL-02 Alta de coche (3 vías)

Las tres vías terminan en el mismo alta: formulario manual, consulta por matrícula/bastidor y lectura de la ficha técnica con IA.

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-02-E01 | Alta a mano con marca, modelo, año, combustible y km | Crea el coche y lo enseña en su garaje | `VehicleRegistrationTest.php`, `VehicleTest.php` |
| FL-02-E02 | Alta por matrícula o bastidor con proveedor configurado | Rellena datos y no guarda bastidor ni campos raros | `VehicleLookupTest.php`, `ApiVehiculoLookupTest.php` |
| FL-02-E03 | Alta por foto de ficha técnica | Lee los datos y deja revisarlos antes de guardar | `DocumentAiProvidersTest.php`, `VehicleFieldCheckerTest.php` |
| FL-02-E04 | Matrícula repetida del mismo usuario, año futuro, VIN mal | Errores claros, no crea el coche | `VehicleRegistrationTest.php`, `EdgeDataTest.php` |
| FL-02-E05 | Doble clic en «Añadir coche» | Un solo coche, misma respuesta que la primera vez | `tests/Feature/DoubleSubmitTest.php` |
| FL-02-E06 | Límite de coches del plan | Al llegar al tope avisa y no crea más | `EnforceVehicleLimit` + `tests/Feature/Modules/Subscription/SubscriptionTest.php` |
| FL-02-E07 | Coche sin ficha técnica ni motor relleno | La ficha, el enlace público y el informe funcionan | `tests/Feature/EdgeDataTest.php` |
| FL-02-E08 | ApiVehiculo sin clave, 429, 500 o sin respuesta | Mensaje en español y se puede rellenar a mano | `ApiVehiculoLookupTest.php` |
| FL-02-E09 | Lector de ficha sin clave, con JSON roto o proveedor caído | Error claro, no guarda basura, no filtra claves | `DocumentReaderFailureTest.php` |
| FL-02-E10 | km enormes o con decimales raros | Se rechaza con mensaje; un km enorme válido (9.999.999) se ve bien | `EdgeDataTest.php` |

Dos personas a la vez: matrícula única por usuario y VIN único global (FL-02-E04); el doble envío se prueba en FL-02-E05.

## FL-03 Mantenimiento y facturas

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-03-E01 | Apuntar un trabajo con km, fecha y coste | Se guarda, actualiza km del coche si procede y suma en estadísticas | `EditMaintenanceTest.php`, `MaintenanceStatsTest.php` |
| FL-03-E02 | Apuntar muchos trabajos antiguos de golpe | Se guardan de más antiguo a más nuevo | `BulkMaintenanceTest.php` |
| FL-03-E03 | Subir factura y leerla con IA | Rellena fecha, km, coste, tipo y taller; revisión antes de guardar | `ReadInvoiceTest.php`, `DocumentReviewStoreTest.php` |
| FL-03-E04 | Leer factura con IA caída, sin clave o sin permiso | Aviso claro, 403 sin permiso, no guarda nada | `ReadInvoiceTest.php` |
| FL-03-E05 | Factura escaneada (OCR) sin clave OCR | La pantalla abre y se puede subir a mano | `InvoiceScanUploadTest.php` *(nuevo)* |
| FL-03-E06 | Fecha futura, coste con coma o km enorme | Errores junto al campo, no guarda | `EdgeDataTest.php` |
| FL-03-E07 | Doble clic en «Guardar trabajo» | Un solo trabajo y una sola factura | `DoubleSubmitTest.php` |
| FL-03-E08 | Fotos del trabajo y averías | Se suben, se ven y se borran con el trabajo | `JobPhotosTest.php`, `VehicleIssuesTest.php` |
| FL-03-E09 | Invitado con permiso de mantenimiento | Puede apuntar lo que permita el dueño; sin permiso, 403 | `SharedVehicleTest.php`, `SharePermissionsTest.php` |
| FL-03-E10 | Plan de mantenimiento y aviso de aceite | Propone intervalos y mueve el aviso al corregir km | `MaintenancePlanTest.php`, `MaintenanceWorkshopPickerTest.php` |

Dos personas a la vez: dueño e invitado apuntando trabajos (FL-03-E09); doble envío (FL-03-E07).

## FL-04 Documentos y permiso de IA

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-04-E01 | Subir y borrar un documento | Se guarda privado, solo lo ve el dueño y se borra con su fichero | `DocumentTest.php`, `PrivateFilesTest.php` |
| FL-04-E02 | Leer documento con IA con permiso dado | Rellena datos y permite revisarlos | `DocumentReaderTest.php`, `DocumentReviewStoreTest.php` |
| FL-04-E03 | Sin permiso de IA | 403 y no llama al proveedor | `DocumentReaderFailureTest.php`, `AiDocumentConsentTest.php` |
| FL-04-E04 | Retirar el permiso de IA | Deja de poder leer documentos y facturas | `AiDocumentConsentTest.php`, `ReadInvoiceTest.php` |
| FL-04-E05 | Proveedor de IA caído o respuesta rota | Error claro, no guarda datos ni claves | `DocumentReaderFailureTest.php`, `DocumentAiProvidersTest.php` |
| FL-04-E06 | Límite diario de lecturas | Corta con aviso y no gasta más cuota | `DocumentReaderFailureTest.php`, `ReadInvoiceTest.php` |
| FL-04-E07 | Otro usuario intenta abrir el documento o su fichero | 403/404, nunca 200 | `CrossAccessTest.php`, `PrivateFilesTest.php` |
| FL-04-E08 | Documento de otro tipo (ITV, seguro, ficha) | Se agrupa por tipo y respeta fechas y caducidad | `DocumentTest.php` |

Servicio externo caído: FL-04-E05 y FL-03-E04. Sin clave configurada, la pantalla avisa de que no está disponible y se rellena a mano.

## FL-05 ITV

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-05-E01 | Primer coche dado de alta | Crea la regla de aviso de ITV por defecto | `tests/Feature/AlertTest.php` |
| FL-05-E02 | ITV próxima o vencida | Aparece en avisos y en el panel del coche | `tests/Feature/Modules/Alerts/VehicleAlertsTest.php` |
| FL-05-E03 | Marcar ITV como hecha | Se mueve la fecha y deja de avisar hasta la siguiente | `tests/Feature/Modules/Alerts/AlertTest.php` |
| FL-05-E04 | Guardar documento de ITV con caducidad | Se ve en documentos y en la ficha | `DocumentTest.php`, `MaintenancePlanTest.php` |

## FL-06 Avisos

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-06-E01 | Aviso por km o por fecha | Se dispara cuando toca, no antes | `tests/Feature/AlertTest.php` |
| FL-06-E02 | Marcar leído / leer todos | Cambia el estado y baja el contador | `AlertTest.php`, `tests/Feature/Modules/Alerts/AlertTest.php` |
| FL-06-E03 | Editar o borrar una regla | Se guarda el cambio o desaparece el aviso | `tests/Feature/Modules/Alerts/AlertTest.php` |
| FL-06-E04 | Push al móvil | Se encola el aviso sin bloquear la petición | `tests/Unit/Modules/Alerts/SendPushJobTest.php` |
| FL-06-E05 | Dos avisos iguales seguidos | No se duplica la notificación | `tests/Feature/Modules/Alerts/AlertTest.php` |
| FL-06-E06 | Aviso de otro usuario | No lo ve ni lo puede marcar (403/404) | `CrossAccessTest.php` |

## FL-07 Compartir enlace e invitación

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-07-E01 | Activar enlace público y abrir sin cuenta | Enseña solo lo permitido, sin matrícula completa, costes ni datos privados; facturas y documentos solo si se marcan | `SharePermissionsTest.php`, `QrTest.php` |
| FL-07-E02 | Crear enlaces con nombre y permisos | Hasta cinco enlaces, cada uno con sus permisos, y se pueden revocar | `SharePermissionsTest.php` |
| FL-07-E03 | Invitar a una persona al coche | Acepta una vez, con permisos concretos; caduca a los 7 días | `SharedVehicleTest.php`, `SharePermissionsTest.php` |
| FL-07-E04 | Invitación usada, caducada, revocada o del propio dueño | Mensaje claro y no enseña datos | `SharedVehicleTest.php` |
| FL-07-E05 | Invitado intenta cambiar permisos, transferir o borrar | 403 | `SharePermissionsTest.php` |
| FL-07-E06 | Invitado apunta km, mantenimiento o avería | Solo si el dueño dio ese permiso | `SharedVehicleTest.php` |
| FL-07-E07 | Más de 5 invitados o muchas peticiones seguidas | Tope y límite de intentos | `SharedVehicleTest.php`, `SharePermissionsTest.php` |
| FL-07-E08 | Dueño revoca o borra cuenta | Se corta el acceso al instante | `SharedVehicleTest.php` |
| FL-07-E09 | Dos personas a la vez sobre el mismo coche | Dueño e invitado ven lo permitido; no se pisan permisos | `SharedVehicleTest.php` + a mano con dos móviles |

## FL-08 Foro

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-08-E01 | Publicar tema con título y cuerpo | Sale en el foro con el nombre corto del autor | `CommunityTest.php`, `ForumPublicTest.php` |
| FL-08-E02 | Tema con emojis o texto muy largo | Se guarda o se rechaza con error claro, nunca 500 | `EdgeDataTest.php` |
| FL-08-E03 | Sin cuenta, leer el foro | Puede leer; escribir le pide entrar | `ForumPublicTest.php` |
| FL-08-E04 | Responder, votar útil y marcar solución | Se guarda y ordena; solo el autor o moderador marca solución | `ForumSolvedFollowTest.php`, `CommentTest.php` |
| FL-08-E05 | Seguir un tema o a una persona | Llega a su actividad y se puede dejar de seguir | `ForumSolvedFollowTest.php`, `UserFollowTest.php` |
| FL-08-E06 | Enlazar una avería del coche | Solo el dueño la enlaza y se cierra al apuntar el trabajo | `ForumIssueTest.php` |
| FL-08-E07 | Buscar temas y sugerencias al escribir | Resultados correctos y sin consultas de más | `CommunitySearchTest.php`, `ForumDiscoveryTest.php` |
| FL-08-E08 | Spam o muchos temas seguidos | Límite de envíos por minuto | `RateLimitTest.php` |
| FL-08-E09 | Dos personas respondiendo a la vez | Se guardan las dos respuestas y el contador es correcto | `ForumSolvedFollowTest.php` + a mano |

## FL-09 Club

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-09-E01 | Publicar un coche con foto y descripción | Sale en el club sin matrícula, km ni costes | `ClubTest.php` |
| FL-09-E02 | Publicar sin foto o coche de otro | Error claro / 403 | `ClubTest.php` |
| FL-09-E03 | Me gusta en un coche | Se pone y se quita; no en el propio | `ClubTest.php` |
| FL-09-E04 | Comentar y moderar un coche | Comentarios visibles y moderables | `CommentTest.php`, `ClubTest.php` |
| FL-09-E05 | Quitar el coche del club o borrar la cuenta | Desaparece con sus fotos | `ClubTest.php` |

## FL-10 Talleres y presupuesto

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-10-E01 | Buscar taller por texto, servicio, marca, distancia y nota | Resultados paginados y ordenados | `WorkshopSearchTest.php` |
| FL-10-E02 | Ver ficha de taller verificado | Datos, opiniones y mapa; taller sin verificar solo lo ve su dueño o admin | `WorkshopTest.php`, `CrossAccessTest.php` |
| FL-10-E03 | Pedir presupuesto | Guarda una foto de los datos; matrícula y bastidor solo si se marcan | `WorkshopQuoteTest.php` |
| FL-10-E04 | El taller responde presupuesto | Solo el dueño del taller, una vez; el cliente recibe aviso | `WorkshopQuoteTest.php` |
| FL-10-E05 | Otro taller o cliente intenta responder | 403 | `WorkshopQuoteTest.php`, `CrossAccessTest.php` |
| FL-10-E06 | Opinión de cliente y moderación | Se publica y un moderador puede ocultarla | `WorkshopSearchTest.php` |
| FL-10-E07 | Reclamar ficha de taller sin dueño | Queda pendiente; solo superadmin aprueba o rechaza | `WorkshopClaimTest.php`, `AdminTest.php` |
| FL-10-E08 | Opiniones de Google sin clave o con Google caído | La ficha sigue funcionando y avisa claro | `GoogleWorkshopReviewsTest.php` |
| FL-10-E09 | Importar talleres de OpenStreetMap | Se importan sin duplicar y con datos válidos | `OsmWorkshopImportTest.php` |
| FL-10-E10 | Dos clientes piden presupuesto al mismo taller a la vez | Cada presupuesto es independiente y el taller los ve en su panel | `WorkshopQuoteTest.php` + a mano |

## FL-11 Rutas y quedadas

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-11-E01 | Dibujar una ruta y guardarla | Calcula distancia y sale en la lista | `TripsTest.php` |
| FL-11-E02 | Ruta con menos de dos puntos o puntos raros | Error claro, no guarda | `TripsTest.php` |
| FL-11-E03 | Ver ruta y descargar GPX sin cuenta | Se ve y se descarga si es visible; oculta da 404 | `TripsTest.php` |
| FL-11-E04 | Recomendar, guardar y comentar una ruta | Una recomendación por persona; comentarios con permisos | `TripsTest.php`, `CommentTest.php` |
| FL-11-E05 | Crear quedada en el futuro y apuntarse | Se guarda, avisa y cuenta asistentes | `TripsTest.php` |
| FL-11-E06 | Quedada en el pasado, cancelada u oculta | No se crea en pasado; cancelada avisa a apuntados; oculta no se comparte | `TripsTest.php` |
| FL-11-E07 | Calendario .ics de una quedada | Descarga correcta con zona horaria; cancelada no | `TripsTest.php` |
| FL-11-E08 | Fotos de ruta y quedada | Límites por persona, permisos y moderación | `TripsTest.php` |
| FL-11-E09 | Dos personas apuntándose a la vez | Plazas y asistencia correctas, sin duplicados | `TripsTest.php` + a mano |

## FL-12 Mensajes

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-12-E01 | Escribir por un anuncio | Crea conversación y avisa al otro | `ListingTest.php` |
| FL-12-E02 | Responder y marcar leído | Se guarda y baja el contador de no leídos | `ListingTest.php` |
| FL-12-E03 | Escribir a un anuncio propio o no activo | Rechazo claro / 404 | `ListingTest.php` |
| FL-12-E04 | Tercero intenta abrir la conversación | 403/404 | `ListingTest.php`, `CrossAccessTest.php` |
| FL-12-E05 | Dos personas escribiendo a la vez | Ambos mensajes quedan en orden | `tests/Unit/Modules/Messaging/NewMessageNotificationTest.php` + a mano |

## FL-13 Borrar cuenta

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-13-E01 | Borrar con contraseña correcta | Borra cuenta, coches, fotos y ficheros propios; no toca lo ajeno | `DeleteAccountTest.php` |
| FL-13-E02 | Contraseña incorrecta o vacía | Error junto al campo y no borra nada | `DeleteAccountTest.php` |
| FL-13-E03 | Con suscripción de pago activa | Avisa y no borra hasta cancelar | `DeleteAccountTest.php` |
| FL-13-E04 | Foro, rutas, quedadas y club | Lo propio desaparece; los temas quedan como «Cuenta borrada» | `DeleteAccountTest.php` |
| FL-13-E05 | Exportar datos antes de borrar | Descarga un archivo con sus datos y solo los suyos | `DataExportTest.php`, `DataExportContrastTest.php` |
| FL-13-E06 | Dos personas con el mismo coche compartido, una borra cuenta | Se corta el acceso compartido del coche | `SharedVehicleTest.php`, `DeleteAccountTest.php` |

## FL-14 Traspaso

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-14-E01 | Crear enlace de traspaso | Enlace válido un tiempo limitado; el coche sigue siendo del vendedor | `VehicleTransferTest.php` |
| FL-14-E02 | El comprador acepta | Pasa al garaje del comprador con historial, sin lo privado del vendedor | `VehicleTransferTest.php` |
| FL-14-E03 | Aceptar el mismo traspaso dos veces o el propio coche | Error claro, no cambia de dueño dos veces | `VehicleTransferTest.php` |
| FL-14-E04 | Traspaso caducado, cancelado o ya usado | 404 y sin datos | `VehicleTransferTest.php` |
| FL-14-E05 | Comprador en el límite de coches de su plan | No acepta y avisa | `VehicleTransferTest.php` |
| FL-14-E06 | Correo sin cuenta recibe el traspaso | Le pide registrarse y no enseña datos hasta aceptar | `VehicleTransferTest.php` |
| FL-14-E07 | Vendedor intenta ofrecer el coche de otro | 403 | `VehicleTransferTest.php` |
| FL-14-E08 | Dos compradores con el mismo enlace | Solo uno acepta; el otro ya no lo encuentra | `VehicleTransferTest.php` (bloqueo en aceptar) + a mano |

## FL-15 Moderación y bloqueo

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-15-E01 | Denunciar tema, respuesta, comentario, foto, ruta, quedada, coche u opinión | Se guarda una denuncia por persona y sale en la lista de moderación | `CommunityTest.php`, `CommentTest.php`, `ClubTest.php`, `TripsTest.php`, `WorkshopSearchTest.php` |
| FL-15-E02 | Usuario normal entra en moderación o intenta ocultar | 403 | `CommunityTest.php`, `CommentTest.php` |
| FL-15-E03 | Moderador oculta y vuelve a mostrar | Lo oculto no se ve ni se comparte; deja de estar en listados | `ForumDiscoveryTest.php`, `ClubTest.php`, `CommunityActivityTest.php` |
| FL-15-E04 | Moderador bloquea un tema | No admite respuestas nuevas; el autor no puede reabrirlo | `CommunityTest.php` |
| FL-15-E05 | Autor intenta editar o borrar lo que ha ocultado moderación | 403 | `CommunityTest.php`, `ClubTest.php` |
| FL-15-E06 | Superadmin gestiona reclamaciones de taller | Aprueba o rechaza; solo hay una pendiente por ficha y usuario | `WorkshopClaimTest.php`, `AdminTest.php` |

## FL-16 Recorrido de todas las rutas

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-16-E01 | Todas las rutas GET con usuario normal, admin, taller y sin cuenta | Ninguna da 500; las privadas nunca dan 200 sin cuenta | `tests/Feature/RouteSweepTest.php` *(nuevo)* |
| FL-16-E02 | Todas las rutas apuntan a un método que existe y su pantalla está creada | Lista de fallos vacía | `tests/Feature/RoutesIntegrityTest.php` |
| FL-16-E03 | Un usuario ajeno entra en recursos privados de otro | 403/404, nunca 200 | `RouteSweepTest.php`, `CrossAccessTest.php` |

## FL-17 Datos vacíos y raros

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-17-E01 | Usuario recién creado, sin nada | Todas sus pantallas abren sin error | `tests/Feature/EdgeDataTest.php` |
| FL-17-E02 | Coche sin motor ni ficha técnica | Ficha, enlace público e informe funcionan | `EdgeDataTest.php` |
| FL-17-E03 | Textos muy largos y emojis | Se guardan o se rechazan con mensaje, nunca 500 | `EdgeDataTest.php` |
| FL-17-E04 | Fechas futuras, importes con coma, litros con coma | Errores junto al campo, no guarda | `EdgeDataTest.php` |
| FL-17-E05 | Kilometrajes enormes | Se rechazan por encima del tope; el máximo válido funciona | `EdgeDataTest.php` |

## FL-18 Rendimiento

| ID | Caso | Resultado esperado | Prueba |
|---|---|---|---|
| FL-18-E01 | Inicio con 1 coche frente a 50 | Mismo número de consultas | `tests/Feature/PerformanceQueryTest.php` |
| FL-18-E02 | Ficha de coche con 50 trabajos, documentos, km y gastos | No crece con los elementos | `PerformanceQueryTest.php` |
| FL-18-E03 | Foro con 50 temas | No crece con los temas | `PerformanceQueryTest.php` |
| FL-18-E04 | Talleres con 50 fichas | No crece con los talleres | `PerformanceQueryTest.php` |
| FL-18-E05 | Club con 50 coches | No crece con los coches | `PerformanceQueryTest.php` |
| FL-18-E06 | Gastos y «Mis anuncios» con muchos elementos | Se paginan (50 y 12 por página) | `PerformanceQueryTest.php` |

Además, en local y en los tests está activo `Model::preventLazyLoading` (`app/Providers/AppServiceProvider.php`): si una pantalla hace una consulta perezosa por elemento, falla durante el desarrollo en vez de esconderse.

Las columnas que se filtran u ordenan con frecuencia llevan índice en la migración aditiva `database/migrations/2026_12_30_000003_add_performance_indexes.php` (se puede deshacer con `migrate:rollback`).
