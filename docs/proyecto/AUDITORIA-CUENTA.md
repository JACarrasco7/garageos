# G22: estado de la auditoria de cuenta, seguridad, cobros, talleres y limpieza

Repaso uno a uno de los puntos del encargo contra el codigo actual. Cada fila dice si ya estaba arreglado, si se ha arreglado ahora o si sigue abierto y por que, con el fichero o la prueba que lo demuestra.

## Cuenta y acceso

| Punto | Estado | Prueba o fichero |
|---|---|---|
| S1 | ya estaba | `ProfileUpdateRequest` exige `current_password` si cambia el correo; `ProfileController` manda verificacion al nuevo y aviso al antiguo. `tests/Feature/ProfileTest.php` (requiere contrasena, avisa al antiguo) |
| S2 | ya estaba | `MailDelivery::attempt` envuelve recuperar contrasena y reenviar verificacion y devuelve mensaje claro. `tests/Feature/Auth/PasswordResetTest.php`, `EmailVerificationTest.php` |
| S3 | ya estaba | `TrustProxies::at(config('app.trusted_proxies', '127.0.0.1,::1'))`; un `X-Forwarded-For` ajeno no cambia la IP ni reinicia el tope. `tests/Feature/Security/RateLimitTest.php` |
| S8 | ya estaba | `Analytics::record` captura cualquier fallo y la portada sigue abriendo. `tests/Feature/AnalyticsOnboardingTest.php` (?la portada abre aunque falle la medicion?) |

## Compartir

| Punto | Estado | Prueba o fichero |
|---|---|---|
| S5 | arreglado ahora (API) | En la API publica, la ficha tecnica (cilindrada y potencia) y el bastidor solo salen con el permiso privado. En la web publica del enlace, la cilindrada y la potencia se siguen mostrando como siempre; el bastidor, la matricula enmascarada y los km ya se respetaban. `app/Modules/Vehicle/Http/Controllers/PublicVehicleController.php`, `app/Http/Controllers/Api/VehicleController.php`; prueba nueva en `tests/Feature/Modules/Vehicle/ItvSharingTest.php` |

## Cobros

| Punto | Estado | Prueba o fichero |
|---|---|---|
| S14 | arreglado ahora | Ademas de estar apagados los cobros, `POST /payments` ya no admite a cualquier usuario ni deja elegir importe, cuenta ni comision: solo superadmin, y la comision la fija el servidor (`billing.platform_fee_percent`). `app/Modules/Billing/Http/Controllers/PaymentController.php`, `config/billing.php`; pruebas nuevas en `BillingRoutesTest.php` |
| S15 | arreglado ahora | Al conectar la cuenta de cobro, si ya existe no se intenta crear otra (redirige a su alta). El webhook de suscripciones (Cashier) tiene su propio secreto (`STRIPE_SUBSCRIPTION_WEBHOOK_SECRET`) y ya no comparte el de cobros. `StripeConnectController.php`, `config/cashier.php`, `config/services.php`; pruebas nuevas en `BillingRoutesTest.php` |
| S16 | arreglado ahora | Las tres pantallas de cobros usan `WebLayout` (mismo menu y estilo) y ya no dicen ?Dashboard de Pagos? ni pintan un h1 propio. `resources/js/Pages/Billing/{Dashboard,Invoices,StripeConnect}.vue`; prueba nueva en `BillingRoutesTest.php` |
| F17 | arreglado ahora | El cobro devolvia al navegador el identificador del intento (`pi_...`) en `client_secret` en vez del secreto; ahora se guarda y se devuelve el `client_secret` real de Stripe. `app/Modules/Billing/Actions/CreatePaymentIntentAction.php`, `app/Modules/Marketplace/Http/Controllers/MarketplaceController.php` (ademas se corrige la pantalla de checkout, que usaba un helper de Inertia inexistente); prueba nueva en `BillingRoutesTest.php` |
| F18 | arreglado ahora | El boton ?Poner a la venta? solo sale con el mercado encendido; el plan de pagos no se puede contratar (sigue aparcado). `resources/js/Pages/Vehicle/Show.vue`; prueba en `BillingRoutesTest.php` |

## Documentos, talleres y limpieza

| Punto | Estado | Prueba o fichero |
|---|---|---|
| F13 | ya estaba | `Money::parse` entiende miles y decimales (?1.234,56 EUR? = 1234,56). `tests/Unit/Support/MoneyTest.php`, `DocumentReaderTest.php`, `DocumentTest.php` |
| F14 | ya estaba | Un solo camino de lectura (`documents.read.analyze`), un permiso de IA y tope diario; el lector antiguo de facturas se retiro. `tests/Feature/Modules/Documents/InvoiceReaderTest.php` |
| F16 | ya estaba | Presupuestos, reclamaciones y trabajos por confirmar avisan al taller por correo, con baja y respeto de preferencias. `tests/Feature/Modules/Maintenance/WorkshopEmailsTest.php` |
| S7 | ya estaba | La pantalla ?Escanear factura? y sus rutas/servicio ya no existen. `tests/Feature/RepasoHallazgosTest.php` |
| F20 | ya estaba (oculto) | Proveedores sigue apagado del menu (`features.providers_enabled = false`) con rutas protegidas. `tests/Feature/UiTest.php` |
| F21 | ya estaba | Marcas, modelos, motores, bastidor y fichas publicas tienen tope de peticiones. `tests/Feature/Api/VehicleApiTest.php`, `tests/Feature/Modules/Vehicle/SharePermissionsTest.php` |
| F22 | arreglado ahora (camara) | La camara por sesion (`CameraCaptureController` y `/camera/auth`) no se usaba en el frontend; se retiro. La copia vieja de Documentos y Mistral ya se habian retirado. `tests/Feature/Security/CrossAccessTest.php` (test nuevo ?F22: la camara por sesion retirada no vuelve?), `tests/Feature/RepasoHallazgosTest.php` |

## Mejoras pedidas

| Punto | Estado | Prueba o fichero |
|---|---|---|
| M3 | ya estaba | Un solo lector para ficha, factura e ITV con un solo permiso (`AnalyzeDocumentAction` + `DocumentReaderInterface`). `tests/Feature/Modules/Documents/*` |
| M10 | ya estaba | Alta rapida del taller desde el correo con enlace firmado y trabajos por confirmar. `tests/Feature/Modules/Maintenance/WorkshopEmailsTest.php` |
| M11 | ya estaba | Panel de administracion solo para superadmin con usuarios, cola, copias y correos fallidos, sin claves ni datos privados. `tests/Feature/Modules/Admin/AdminTest.php` |

## Resumen

- **Arreglado ahora**: S5, S14, S15, S16, F17, F18, F22 (camara por sesion).
- **Ya estaba**: el resto de puntos.
- **Abierto**: ninguno.
