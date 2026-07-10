# Guía Técnica: Sistema de Roles y Suscripciones

## Instalación

El paquete `spatie/laravel-permission` ya está instalado en `composer.json`.

## Migraciones

### 1. Tablas de Spatie Permission
```bash
php artisan migrate
```
Crea: `roles`, `permissions`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`

### 2. Tabla de Contactos
```bash
php artisan migrate
```
Crea: `contacts` (tabla separada para datos de contacto)

## Seeders

```bash
php artisan db:seed --class=RoleSeeder
php artisan db:seed --class=SuperAdminSeeder
```

Crea los roles:
- `superadmin` - Super administrador (acceso total)
- `admin` - Administrador
- `importer` - Importador
- `user` - Usuario normal

### SuperAdmin
Usuario por defecto:
- Email: `jacarrasco@garageos.com`
- Password: `admin`
- Rol: `superadmin`

> Los seeders usan `firstOrCreate` — son idempotentes, se pueden ejecutar múltiples veces sin errores.

## Configuración

### config/permission.php
```php
return [
    'table_names' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        // ...
    ],
    'models' => [
        'permission' => Spatie\Permission\Models\Permission::class,
        'role' => Spatie\Permission\Models\Role::class,
    ],
];
```

### config/subscription.php
```php
return [
    'features' => [
        'vehicles.create' => ['plans' => ['free', 'pro', 'importer'], 'limits' => ['free' => 3]],
        'marketplace.create' => ['plans' => ['pro', 'importer']],
        // ...
    ],
    'plans' => [
        'free' => ['name' => 'Gratuito', 'price' => 0, ...],
        'pro' => ['name' => 'Pro', 'price' => 999, ...],
        'importer' => ['name' => 'Importador', 'price' => 1999, ...],
    ],
];
```

## Uso en Código

### Asignar rol al usuario
```php
$user->assignRole('user');
```

### Verificar rol
```php
$user->hasRole('importer');
$user->isAdmin();
$user->isImporter();
```

### Resolver plan actual
```php
$user->getPlanKey();  // 'free' | 'pro' | 'importer'
```
> Mapea `stripe_price` de la suscripción contra los `stripe_price_id` del config.
> Si no hay suscripción activa, retorna `'free'`.

### Verificar feature
```php
$user->hasFeature('marketplace.create');
```
> Usa `getPlanKey()` internamente. Accede al config sin dot-notation (las keys como `vehicles.create` tienen dots).

### Verificar límite
```php
$user->canCreateVehicle();
$user->getVehicleLimit();  // 3 | null (ilimitado)
```
> Lee desde `config('subscription.features')['vehicles.create']['limits']` directamente.

## Middleware

### RoleMiddleware
```php
Route::middleware('role:importer')->group(function () {
    // Solo importadores
});
```

### SubscriptionMiddleware
```php
Route::middleware('subscription:marketplace.create')->group(function () {
    // Solo usuarios con suscripción que tengan el feature
});
```

## Comandos Artisan

```bash
# Convertir usuario a importador
php artisan user:make-importer email@dominio.com
php artisan user:make-importer email@dominio.com --force
```

## Listener: AssignRoleOnSubscription ⚠️ DESACTIVADO

~~Escucha el evento `Login` y sincroniza los roles según la suscripción activa.~~

**DESACTIVADO** porque hacía `syncRoles(['user'])` en cada login, eliminando roles `admin`/`superadmin`.

Se reactivará cuando el sistema de pagos esté operativo. Mientras tanto, los roles se asignan:
- Al registrarse: `RegisteredUserController` asigna `user`
- Manualmente vía seeder, Tinker o comando `user:make-importer`
- En `SubscriptionController::success()` al completar checkout (cuando Stripe funcione)

## Testing

```php
// Crear usuario con rol
$user = User::factory()->create();
$user->assignRole('importer');

// Tests existentes
php artisan test --filter=RolesTest           // 12 tests
php artisan test --filter=SubscriptionHelpersTest  // 7 tests
```

### RolesTest (12 tests)
- Roles helpers (`isAdmin`, `isImporter`, `isUser`, `isSuperAdmin`)
- Rol `workshop` existe en BD
- Middleware `role:` permite/deniega según rol
- Middleware requiere autenticación
- `getPlanKey()` retorna `'free'` sin suscripción
- `getVehicleLimit()` retorna 3 para free
- `hasFeature()` para free (marketplace.view ✅, marketplace.create ❌)
- Scopes `admins()`, `importers()`

### SubscriptionHelpersTest (7 tests)
- `SubscriptionHelper::getPlan()` retorna free con datos correctos
- `canAddVehicle()` true sin vehículos
- `getRemainingVehicles()` retorna 3 para free
- Middleware `subscription:` redirige sin feature
- Middleware requiere autenticación
- Middleware `vehicle.limit` aplica a no suscritos
