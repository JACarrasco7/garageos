# Estado de los hallazgos de las auditorías (G11)

Repaso uno a uno de los puntos del encargo. Cada fila indica si ya estaba arreglado antes de este encargo, si se ha arreglado ahora o si queda pendiente, dónde está el arreglo y qué prueba lo demuestra.

Estados posibles:

- **Arreglado antes**: el código actual ya lo resolvía y la suite tenía un test que lo cubre.
- **Arreglado antes (test añadido ahora)**: el código ya lo resolvía, pero el test que lo cubre se ha añadido en este encargo.
- **Arreglado ahora**: se ha corregido en este encargo con un test que antes fallaba.
- **Pendiente**: no se toca y se explica por qué.
- **No hacer**: descartado por decisión del encargo.

## Coche

| Punto | Qué era | Estado | Dónde | Test que lo prueba |
|---|---|---|---|---|
| F1 | «Compartir» y «Apunta la ITV» en móvil cambian de pestaña pero no bajan a ella | Arreglado antes (G6) | `resources/js/Pages/Vehicle/Show.vue`: `openTab(id, true)` hace `await nextTick()` y `tabsBar.scrollIntoView`; `@share` y `@itv` pasan `true` | `tests/Feature/WebLayoutScrollTest.php` · «en el móvil compartir y apuntar la ITV cambian de pestaña y llevan hasta ella» |
| F2 | No se puede borrar un coche y tope de 3 sin plan de pago (decidido: quitar el tope) | Arreglado antes (G2) | `DeleteVehicleAction` pide confirmación con matrícula o nombre y borra datos y ficheros; `config/subscription.php` deja el tope apagado por defecto (`vehicle_limit_enabled = false`) | `tests/Feature/Modules/Vehicle/VehicleDeletionTest.php` · 3 tests; `tests/Feature/SubscriptionHelpersTest.php` · «sin tope se pueden añadir más de tres coches y con el tope activado el cuarto se bloquea»; `tests/Feature/RolesTest.php` · «usuario free no tiene límite de vehículos salvo que se active el tope» |
| F3 | Foto del coche en móvil y Editar arriba | Arreglado antes (G6) | `VehicleHero.vue` pinta la foto en la cabecera (`PageHeader #photo`) y el botón Editar en `#actions`, visibles también en móvil | `tests/Feature/UiTest.php` · «F3: la ficha del coche enseña la foto arriba y tiene Editar a mano» |

## Compartir

| Punto | Qué era | Estado | Dónde | Test que lo prueba |
|---|---|---|---|---|
| F4 | Matrícula oculta en parte para el comprador | Arreglado antes (G3) | `SharePermissions::maskPlate` y `share_private`; se aplica en ficha pública, API y PDF | `tests/Feature/Modules/Vehicle/SharePrivacyTest.php` · 3 tests «F4: …» |
| F5 | El enlace no se puede apagar | Arreglado antes (G3) | `vehicles.share_enabled` y `share_expires_at`; enlaces con nombre revocables (`revoked_at`) | `tests/Feature/Modules/Vehicle/SharePrivacyTest.php` · «F5: el dueño puede apagar y encender el enlace principal», «F5/M4: … caducidad opcional…»; `tests/Feature/Modules/Vehicle/SharePermissionsTest.php` · «el dueño crea hasta cinco enlaces públicos con nombre y permisos, y los revoca» |
| F6 | El texto dice que se ve la ITV y viene apagada | Arreglado antes (G3/G4) | La casilla «Mostrar la ITV» viene apagada por defecto (`share_itv = false`) y el texto de `Show.vue` dice lo que pasa según el estado; el resumen de compartir usa el mismo dato | `tests/Feature/Modules/Vehicle/ItvSharingTest.php` · «la ITV no sale en la página compartida ni en el PDF si el dueño no la incluye»; `tests/Feature/Modules/Vehicle/SharePrivacyTest.php` · «F6/M6: la ficha resume lo marcado…» |
| F7 | Fotos privadas salen rotas al invitado | Arreglado antes (G3, test añadido ahora) | Se excluyen las categorías privadas (`VehiclePhoto::PRIVATE_CATEGORIES`) en la ficha compartida y en la pública, y sus rutas de descarga devuelven 404 | `tests/Feature/Modules/Vehicle/SharePrivacyTest.php` · «F7: el invitado no recibe fotos privadas del coche» y «F7: un enlace público con fotos activadas no enseña ni sirve las fotos privadas» (añadido ahora) |
| S4 | Enlaces con nombre enseñan averías por defecto | Arreglado antes (G3) | `SharePermissions::LINK_PRESETS['comprador']['issues'] = false` y `forLink()` arranca con averías apagadas | `tests/Feature/Modules/Vehicle/SharePrivacyTest.php` · «S4: las averías vienen apagadas por defecto en todos los enlaces y con casilla explícita» |
| S5 | Direcciones técnicas dan matrícula, km, ficha y papeles de ITV aunque estén ocultos | Arreglado antes (G1) | La API pública y la ficha compartida aplican los permisos del enlace/invitación y los ajustes del dueño; los documentos de ITV, km, bastidor y datos de ficha se omiten sin permiso | `tests/Feature/Api/VehicleApiTest.php` · «la api pública no enseña km, ficha ni historial si el dueño no comparte», «la api pública no enseña la ITV si el dueño no la comparte», «la api pública de un enlace respeta sus permisos»; `tests/Feature/Modules/Vehicle/SharePermissionsTest.php` · «cada permiso de ver de un enlace público abre solo lo suyo y sin permiso no viaja el dato», «las descargas públicas comprueban permiso, enlace y que el recurso sea del coche»; `tests/Feature/Modules/Vehicle/ItvSharingTest.php` |

## ITV y avisos

| Punto | Qué era | Estado | Dónde | Test que lo prueba |
|---|---|---|---|---|
| F8 | ITV sin km se guarda como 0 km | Arreglado antes (G2) | La ITV sin km guarda `km_at_service = null` y no toca el kilometraje del coche | `tests/Feature/Modules/Vehicle/ItvInspectionTest.php` · «una ITV sin kilómetros se guarda sin km y no sale como 0 km en el historial ni en el enlace» |
| F9 | Fecha del aviso y de la ficha distintas | Arreglado antes (G2) | `ItvPanel::nextDate` lee primero el aviso de ITV; la ficha y el aviso usan la misma fecha | `tests/Feature/Modules/Vehicle/ItvInspectionTest.php` · «la fecha del aviso de ITV es la única que manda en la ficha y cambiarla a mano la cambia» |
| F10 | «Hecho» borra la fecha | Arreglado antes (G2) | `AlertRule::complete()` calcula la siguiente fecha de ITV (o la pide) y avanza los anuales al año siguiente | `tests/Feature/Modules/Vehicle/ItvInspectionTest.php` · «marcar hecho el aviso de ITV calcula la siguiente fecha o la pide si no se puede calcular»; `tests/Feature/Modules/Alerts/VehicleAlertsTest.php` · «se añaden avisos propios, se marcan como hechos y se borran» |
| F11 | La campana cuenta avisos que la lista no enseña | Arreglado antes (G5) | La campana y la lista usan solo notificaciones `inApp()`; lo enviado solo por correo no se cuenta ni se lista | `tests/Feature/Modules/Alerts/ItvAlertsTest.php` · «con solo el correo activado la campana y la lista no cuentan avisos que no enseñan» |
| F12 | El margen de días no se aplica a la ITV | Arreglado antes (G2) | La evaluación de la ITV usa el `advance_days` del aviso del usuario | `tests/Feature/Modules/Alerts/ItvAlertsTest.php` · «el margen de días elegido por el usuario también se aplica a la ITV» |

## Otros

| Punto | Qué era | Estado | Dónde | Test que lo prueba |
|---|---|---|---|---|
| F13 | Importe con miles mal leído | **Arreglado ahora** | Nuevo `App\Support\Money::parse` entiende coma o punto decimal y separadores de miles (`1.234,56`, `1,234.56`, `18.450`, `1.234,56 €`). Se usa en `InvoiceDataSanitizer::cost`, `DocumentDataSanitizer::decimal` y `ParseDocumentJob::extractAmount` (antes `1.234,56 €` se quedaba en 1234 o 1,23) | `tests/Unit/Support/MoneyTest.php` (formatos válidos e inválidos); `tests/Feature/Modules/Documents/DocumentReaderTest.php` · «F13: lee importes con separador de miles en vez de confundirlos con decimales»; `tests/Feature/Modules/Documents/DocumentTest.php` · «F13: el lector de texto de la factura entiende el importe con miles» |
| F14 | Dos lectores de facturas | Arreglado antes (G5) | Un solo camino de lectura en `Documents` (`documents.read.analyze`), un permiso de IA y tope diario; retirado el lector antiguo de `Maintenance` | `tests/Feature/Modules/Documents/InvoiceReaderTest.php` · «solo queda un permiso de IA y un camino de lectura de facturas», «la factura se lee por el único camino (Documentos)…» |
| F15 | Archivar conversación la archiva al otro | Arreglado antes (G3) | Archivo por participante en `Conversation` / `MessagingController` | `tests/Feature/Modules/Messaging/ArchiveParticipantsTest.php` · 2 tests «F15: …» |
| F16 | Presupuestos y reclamaciones no avisan al taller por correo | Arreglado antes (G5) | Correos `WorkshopQuoteRequestMail`, `WorkshopClaimResolvedMail` y `WorkshopJobMail` con baja y respeto de preferencias | `tests/Feature/Modules/Maintenance/WorkshopEmailsTest.php` · «cuando un cliente pide presupuesto el taller lo ve en la app y recibe el correo», «al aprobar o rechazar una reclamación el taller recibe además el correo», «un trabajo apuntado en un taller con dueño le avisa en la app y por correo…» |
| F19 | Portada dice que leer facturas y PDF son de pago | Arreglado antes (G4) | `HomeContent` sin menciones a pago, planes ni suscripción | `tests/Feature/UiTest.php` · «F19: la portada no presenta facturas ni PDF como de pago» |
| F20 | Proveedores repite Talleres (decidido: fuera del menú) | Arreglado antes (G4/G7) | `config/features.php` con `providers_enabled = false`; cabecera, pie y menú lateral filtran Proveedores; las rutas siguen protegidas | `tests/Feature/UiTest.php` · «menu: Mercado, Importar y Proveedores están apagados por defecto», «menu: la cabecera y el pie públicos esconden Mercado con la opción apagada», «menu: el lateral y el menú móvil…» |
| F21 | Consultas públicas sin límite de peticiones | Arreglado antes (G1/G7) | Topes en la API pública de vehículos, catálogo, consulta por bastidor, fichas compartidas y descargas; foro público, búsqueda y temas parecidos con sus propios límites | `tests/Feature/Api/VehicleApiTest.php` · «las rutas públicas de coche tienen límite de peticiones», «el catálogo de marcas, modelos y motores tiene un tope holgado configurable», «la consulta por bastidor mantiene el límite estricto»; `tests/Feature/Modules/Vehicle/SharePermissionsTest.php` · «las páginas de ficha limitan a 60 peticiones por minuto e ip y token», «las descargas públicas permiten 600 peticiones por minuto…»; `tests/Feature/Modules/Community/CommunitySearchTest.php` · «el buscador corta al pasar el límite de peticiones»; `tests/Feature/Modules/Community/ForumPublicTest.php` · «las rutas públicas del foro tienen límite de peticiones» |
| F22 | Código sin usar | Arreglado antes (A6, test añadido ahora) | A6 retiró servicios, comandos, controladores, rutas `/api/database` y configs sin uso, y el `InvoiceScan` de Billing. `UiTest` vigila componentes Vue huérfanos | `tests/Feature/RepasoHallazgosTest.php` · «F22: el código muerto retirado no vuelve al proyecto» (añadido ahora); `tests/Feature/UiTest.php` · «no quedan componentes sin ningún uso» |

## Seguridad

| Punto | Qué era | Estado | Dónde | Test que lo prueba |
|---|---|---|---|---|
| S1 | Cambiar correo sin contraseña ni aviso | Arreglado antes (G1) | `ProfileUpdateRequest` exige `current_password` si cambia el correo; se manda verificación al nuevo y aviso `EmailChangedMail` al antiguo | `tests/Feature/ProfileTest.php` · «test_email_change_requires_current_password», «test_email_change_with_password_verifies_new_address_and_warns_old_one»; `tests/Feature/Auth/EmailVerificationTest.php` · «cambiar el correo en el perfil obliga a verificar otra vez y manda el correo nuevo» |
| S2 | Error si el correo no se envía | Arreglado antes (G1) | `MailDelivery::attempt` envuelve los envíos y devuelve mensaje de error claro sin romper la acción | `tests/Feature/ProfileTest.php` · «test_email_change_does_not_fail_when_mail_provider_fails»; `tests/Feature/Auth/RegistrationTest.php` · «si falla el correo de verificación la cuenta queda creada y autenticada»; `tests/Feature/Auth/PasswordResetTest.php` · «recuperar la contraseña no rompe si falla el correo»; `tests/Feature/Auth/EmailVerificationTest.php` · «reenviar la verificación no rompe si falla el correo» |
| S3 | IP del visitante falsificable | Arreglado antes (G1) | Solo se confía en el proxy local (`config/app.php` `trusted_proxies` y `TrustProxies::at`); `X-Forwarded-For` de terceros no cambia la IP ni reinicia el límite | `tests/Feature/Security/RateLimitTest.php` · «por defecto solo se confía en el proxy local», «cambiar X-Forwarded-For no reinicia el límite de intentos de entrada» |
| S7 | Pantalla «Escanear factura» | Arreglado antes (A6, test añadido ahora) | Retirada la pantalla `Billing/InvoiceScan.vue`, sus rutas `billing.invoices.scan.*` y el servicio `InvoiceOcrService` | `tests/Feature/RepasoHallazgosTest.php` · «S7: la pantalla de escanear factura y sus rutas ya no existen» (añadido ahora) |
| S8 | Portada caída si falla el contador | Arreglado antes (G1) | `Analytics::record` captura cualquier fallo, lo registra y la portada sigue abriendo | `tests/Feature/AnalyticsOnboardingTest.php` · «la portada abre aunque falle la medición» |
| S9 | Foto como opción principal con lector apagado | Arreglado antes (G5) | En `Vehicle/Create.vue` la opción «Foto de la ficha» solo existe y es la principal si `documentReaderAvailable`; si no, empieza por matrícula o a mano | `tests/Feature/Modules/Vehicle/VehicleRegistrationTest.php` · «sin lector de ficha el alta no ofrece la foto y empieza por matrícula o a mano» |
| S10 | Botón del asistente tapa Guardar | Arreglado antes (G6/G9) | Botón del asistente en `bottom-[5.5rem]`, barra de guardar fija con `pr-20` y contenido con `pb-24` | `tests/Feature/DisenoCombinadoTest.php` · «apuntar un trabajo guarda con una barra fija en móvil que no tapa el asistente»; `tests/Feature/WebLayoutScrollTest.php` · «el botón flotante del asistente no tapa el guardar de apuntar un trabajo»; `tests/Feature/DisenoRestoTest.php` · «el perfil guarda con una barra fija que no tapan la barra inferior ni el asistente» |
| S11 | Cabecera se sale en móvil con sesión | Arreglado antes (G4/G6/G9, test añadido ahora) | `WebHeader` usa `PageHeader` con título `min-w-0 truncate`; `PageHeader` reparte con `min-w-0 flex-1` y acciones `shrink-0`; la cabecera pública envuelve con `flex-wrap` | `tests/Feature/RepasoHallazgosTest.php` · «S11: la cabecera con sesión no se sale en móvil» (añadido ahora); `tests/Feature/UiTest.php` · «S11: la cabecera pública envuelve en móvil y enseña Crear cuenta sin sesión» |
| S12 | Pantallas sin título principal | Arreglado antes (G4/G9) | La cabecera común pinta el único `<h1>`; las páginas con sesión no repiten `h1` y las públicas tienen exactamente uno | `tests/Feature/UiTest.php` · 3 tests «S12: …»; `tests/Feature/DisenoRestoTest.php` · «las pantallas del resto…» |
| S13 | Exportación incompleta | Arreglado antes (G3) | `ExportUserDataAction` incluye mensajes, avisos, presupuestos, notas e ITV solo del usuario | `tests/Feature/Modules/Identity/DataExportCompleteTest.php` · «S13: la exportación incluye mensajes, avisos, presupuestos, notas e ITV solo del propio usuario» |
| S14-S16 | Cobros: cerrarlos (rutas inaccesibles) mientras no haya Stripe | Arreglado antes (G1) | `billing.peer_payments_enabled = false` por defecto; middleware `peer.payments` devuelve 404 en `/stripe/connect`, `/billing`, `/payments` y `/billing/webhook`; webhook de suscripciones es el de Cashier | `tests/Feature/Modules/Billing/BillingRoutesTest.php` · «los cobros entre usuarios y Stripe Connect están cerrados por defecto», «al activar la opción se abren las rutas de cobros y Stripe Connect», «la portada tiene nombre de ruta y el webhook de suscripciones es el de Cashier» |
| S17 | Importar fuera del menú | Arreglado antes (G4/G7) | `features.import_enabled = false`; el menú lateral filtra Importar y la portada no lo enlaza; las rutas siguen existiendo y protegidas | `tests/Feature/UiTest.php` · «menu: Mercado, Importar y Proveedores están apagados por defecto», «menu: la cabecera y el pie públicos…», «menu: el lateral y el menú móvil…», «menu: las rutas aparcadas siguen existiendo y protegidas» |

## No hacer

| Punto | Qué era | Estado | Dónde | Test que lo prueba |
|---|---|---|---|---|
| F17/F18 | Compraventa | No hacer (decisión del encargo): solo ocultar del menú | Mercado e Importar quedan apagados por defecto (`config/features.php`) y filtrados del menú; las rutas siguen existiendo y protegidas | `tests/Feature/UiTest.php` · «menu: Mercado, Importar y Proveedores están apagados por defecto», «menu: las rutas aparcadas siguen existiendo y protegidas» |

## Resumen

- **Arreglado ahora**: F13 (lectura de importes con miles).
- **Arreglado antes con test añadido ahora**: F7 (caso del enlace público con fotos privadas), F22, S7, S11 (cabecera con sesión en móvil).
- **Arreglado antes**: el resto (F1-F6, F8-F12, F14-F16, F19-F21, S1-S5, S8-S10, S12-S17).
- **Pendiente**: ninguno.
- **No hacer**: F17/F18 (compraventa), solo ocultos del menú.
