# Sistema de Usuarios, Roles y Suscripciones

## Arquitectura

```
┌─────────────────┐     ┌─────────────────┐     ┌─────────────────┐
│     Roles       │     │   Planes        │     │  Features       │
├─────────────────┤     ├─────────────────┤     ├─────────────────┤
│ superadmin      │     │ free (€0)       │     │ marketplace.*   │
│ admin           │     │ pro (€9.99)     │     │ imports.*       │
│ importer        │     │ importer (€19.99)│    │ vehicles.*      │
│ user            │     └─────────────────┘     └─────────────────┘
│ workshop        │
└─────────────────┘
```

## Roles Disponibles

| Rol | Descripción | Permisos |
|-----|-------------|----------|
| **superadmin** | Super administrador | Acceso total, gestión de claves Stripe, roles |
| **admin** | Administrador del sistema | Acceso completo a dashboard, gestión de usuarios, roles |
| **importer** | Importador de vehículos | Crear anuncios, gestionar importaciones, recibir ofertas |
| **user** | Usuario normal | Ver dashboard, gestionar perfil y vehículos |
| **workshop** | Taller mecánico | Ver dashboard, gestionar perfil |

## Planes de Suscripción

| Plan | Precio | Límite vehículos | Marketplace | Importaciones |
|------|--------|------------------|-------------|---------------|
| **Gratuito** | €0 | 3 | Ver | ❌ |
| **Pro** | €9.99/mes | Ilimitado | Crear/comprar | Crear |
| **Importador** | €19.99/mes | Ilimitado | Todo | Todo + recibir ofertas |

## Features Matrix

| Feature | Free | Pro | Importer |
|---------|------|-----|----------|
| `vehicles.create` | ✅ (3 max) | ✅ (∞) | ✅ (∞) |
| `marketplace.view` | ✅ | ✅ | ✅ |
| `marketplace.create` | ❌ | ✅ | ✅ |
| `marketplace.buy` | ❌ | ✅ | ✅ |
| `imports.create` | ❌ | ✅ | ✅ |
| `imports.receive` | ❌ | ❌ | ✅ |
| `documents.ocr` | ❌ | ✅ | ✅ |
| `reports.pdf` | ❌ | ✅ | ✅ |

> ⚠️ Las suscripciones están en **standby**. Stripe no configurado. Los límites del plan `free` (3 vehículos) sí se aplican vía middleware `vehicle.limit`.

## Modelos

### User
```php
// Verificar rol
$user->isAdmin()              // true si es admin
$user->isImporter()            // true si es importador
$user->isUser()                // true si es usuario normal
$user->isSuperAdmin()          // true si es superadmin

// Plan actual (resuelve stripe_price → plan key del config)
$user->getPlanKey()            // 'free' | 'pro' | 'importer'

// Verificar feature
$user->hasFeature('marketplace.create')
$user->hasFeature('imports.receive')

// Límites
$user->getVehicleLimit()       // 3 | null (ilimitado)
$user->canCreateVehicle()      // Puede crear más vehículos?
```

> ⚠️ `hasFeature()` y `getVehicleLimit()` usan `getPlanKey()` que mapea el `stripe_price` de la suscripción contra los `stripe_price_id` del config. Si no hay suscripción activa, resuelve a `'free'`.

### Contact (tabla separada)
```php
$user->contact;  // Relación HasOne
$user->contact->is_public;  // Visibilidad
```

## Middleware

### RoleMiddleware
```php
Route::middleware('role:importer')->group(function () { ... });
```

### SubscriptionMiddleware
```php
Route::middleware('subscription:marketplace.create')->group(function () { ... });
```

## Comandos Artisan

```bash
# Convertir usuario a importador
php artisan user:make-importer user@email.com
php artisan user:make-importer user@email.com --force
```

## Flujo de Registro

1. Usuario se registra → rol `user` asignado automáticamente (`RegisteredUserController`)
2. Usuario elige plan → se crea suscripción (⚠️ standby, Stripe no configurado)
3. Si elige `importer` → rol cambiado a `importer`
4. ~~Al login → listener sincroniza roles~~ **DESACTIVADO** (suscripciones standby)

> ⚠️ El listener `AssignRoleOnSubscription` está **desactivado** porque reseteaba roles en cada login. Se reactivará cuando el sistema de pagos esté operativo.

## Archivos Clave

| Archivo | Propósito |
|---------|-----------|
| `config/subscription.php` | Matrix de features y planes |
| `app/Models/User.php` | Métodos de acceso (`getPlanKey`, `hasFeature`, `getVehicleLimit`) |
| `app/Models/Contact.php` | Datos de contacto separados |
| `app/Http/Middleware/SubscriptionMiddleware.php` | Control de acceso por feature |
| `app/Http/Middleware/EnforceVehicleLimit.php` | Límite de vehículos según plan |
| `app/Http/Middleware/RoleMiddleware.php` | Control de acceso por rol |
| `app/Listeners/AssignRoleOnSubscription.php` | ⚠️ DESACTIVADO (standby) |
| `app/Helpers/SubscriptionHelper.php` | Helpers de plan y vehículos |
| `app/Console/Commands/MakeImporterCommand.php` | Conversión a importador |
| `database/seeders/RoleSeeder.php` | Seed de roles (idempotente) |
| `database/seeders/SuperAdminSeeder.php` | Seed de superadmin (idempotente) |
| `tests/Feature/RolesTest.php` | Tests de roles (12) |
| `tests/Feature/SubscriptionHelpersTest.php` | Tests de suscripciones (7) |

## Tests

- **60 tests totales** (0 fallidos)
- **19 tests nuevos** de roles y suscripciones
- Cobertura: helpers, middlewares, scopes, plan key, features, límites
