# Propuesta: Proveedores y Talleres duplican reseñas (NO unir)

Decisión del encargo: no unir los módulos. Este documento propone cómo dejar uno solo más adelante,
sin borrar ni tocar datos ahora.

## Qué hay hoy

| Módulo | Tablas | Dueño del código | Rutas |
|---|---|---|---|
| Proveedores | `providers`, `provider_services`, `provider_availability`, `provider_reviews` (`2026_07_03_000001_create_providers_tables.php`) | `app/Modules/Providers` | `providers.index`, `providers.show`, `providers.create/store/edit/update`, `providers.reviews.store` |
| Talleres | `workshops`, `workshop_reviews`, `workshop_claims`, `workshop_quotes` (`2026_06_14_000010_create_workshops_table.php`, `2026_07_01_000000_add_workshop_marketplace_fields.php`, `2026_12_27_000007_create_workshop_claims_table.php`) | `app/Modules/Maintenance` | `workshops.public`, `workshops.public.show`, `workshops.reviews.reply`, `workshops.google-reviews`, `workshops.search`, `workshops.review`, `workshops.claim`, `workshops.profile`, `workshops.verify`, `workshops.mine` |

Diferencias clave:

- **Talleres** (`workshops`) es el módulo vivo: está en el menú (`Talleres`), en el alta de coches, en presupuestos, reclamaciones de ficha, respuestas del taller, reseñas de Google, sitemap y moderación.
- **Proveedores** (`providers`) no tiene enlace en el menú ni en ninguna pantalla; solo se llega por URL (`/providers`). Tiene servicios con precio y disponibilidad semanal que Talleres no tiene, y una tabla de reseñas propia (`provider_reviews`) que duplica `workshop_reviews`.

Riesgo actual: dos listas de reseñas de talleres/proveedores con tablas, valoraciones medias y formularios distintos.

## Propuesta (para decidir por el dueño)

1. **Quedarse con Talleres** como única ficha de taller y de reseñas. `workshops` ya cubre: nombre, dirección, ciudad, teléfono, web, servicios, verificado, logo, reseñas con respuesta del taller y reclamación de propiedad.
2. **Qué hacer con Proveedores** (elegir una, no las dos):
   - **A. Retirar Proveedores**: quitar sus rutas del `Route::require` de `routes/web.php` (línea 93), ocultar sus pantallas y dejar las tablas congeladas. Es la opción más barata.
   - **B. Fusionar Proveedores dentro de Talleres**: llevar solo lo que Talleres no tiene (servicios con precio/duración y disponibilidad semanal) como tablas nuevas colgadas de `workshops`.
3. **Reseñas**: `provider_reviews` no se copia a `workshop_reviews` sin revisar antes (puede haber reseñas inventadas o duplicadas). Si se fusiona, migrar solo reseñas con usuario existente y `created_at`, y marcar en `workshop_reviews` el origen (`imported_from` = `provider_review_id`).

## Pasos de migración (opción B, con migraciones aditivas y reversibles)

Ninguna migración se aplica en este encargo. Las que harían falta:

1. `add_provider_id_to_workshops`: añadir `workshops.provider_id` nullable y único (`foreignId('provider_id')->nullable()->constrained('providers')->nullOnDelete()`). Reversible: `dropConstrainedForeignId('provider_id')`.
2. `move_provider_services_to_workshops`: crear `workshop_services` (`workshop_id`, `name`, `description`, `price`, `duration_minutes`, `category`) copiando `provider_services` de los proveedores enlazados. Reversible: `dropIfExists('workshop_services')`.
3. `move_provider_availability_to_workshops`: crear `workshop_availability` (`workshop_id`, `day_of_week`, `start_time`, `end_time`, `is_available`) copiando `provider_availability`. Reversible: `dropIfExists`.
4. `link_providers_to_workshops` (solo datos, ejecutada a mano y revisada): emparejar por `user_id` + `business_name` ≈ `workshops.name`, o por `user_id` si solo hay un taller. Lo que no case se deja sin tocar y se lista para revisar.
5. `import_provider_reviews` (solo datos, revisada): copiar las reseñas válidas a `workshop_reviews` con marca de origen. Antes: contar `provider_reviews`, `workshop_reviews` y duplicados por `(workshop_id, user_id)`.
6. **Cambio de código**: mover `ProviderController` y vistas a `Workshop` o redirigir `providers.show` a `workshops.public.show`. Retirar `providers.*` de la navegación.
7. **Limpieza futura** (otra entrega, cuando la fusión lleve tiempo estable): borrar `provider_services`, `provider_availability`, `provider_reviews` y `providers`. Nunca en la misma entrega que la copia.

## Decisiones pendientes

- ¿Opción A (retirar Proveedores) u opción B (fusionar en Talleres)? Requiere respuesta del dueño.
- Si se fusiona: ¿qué hacer con proveedores que no tengan taller equivalente?
- ¿Qué hacer con las reseñas de `provider_reviews` que no tengan usuario válido?
