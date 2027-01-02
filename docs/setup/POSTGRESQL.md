# PostgreSQL Setup — GarageOS

## Producción / Dev (Docker)

```bash
docker-compose up -d postgres
docker-compose up app
```

## Local (Laragon)

1. Instalar PostgreSQL 16+
2. Crear DB:
```sql
CREATE DATABASE garageos;
CREATE USER garageos WITH PASSWORD 'garageos';
GRANT ALL PRIVILEGES ON DATABASE garageos TO garageos;
```

3. Configurar `.env`:
```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=garageos
DB_USERNAME=garageos
DB_PASSWORD=garageos
```

4. Migrar:
```bash
php artisan migrate
```

## Tests (SQLite en memoria)

`phpunit.xml` mantiene SQLite para tests por velocidad y aislamiento.
```
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
```

## Pasar toda la batería contra PostgreSQL

Producción usa PostgreSQL y las pruebas usan SQLite, así que conviene pasar la batería entera contra PostgreSQL de vez en cuando (por ejemplo, antes de una subida que toque consultas, migraciones o fechas). En este PC hay PostgreSQL 16 local; el script toma la conexión `pgsql` de la configuración del proyecto y cambia **solo** el nombre de la base:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\probar-postgres.ps1
```

- Crea la base vacía `garageos_test` si no existe y ejecuta allí todas las migraciones y pruebas.
- Nunca usa la base de desarrollo ni la de producción: solo `garageos_test`.
- No hace falta pasar la contraseña a mano: el script la lee de la configuración local sin mostrarla.
- Para pasar solo un archivo de pruebas: `powershell -ExecutionPolicy Bypass -File scripts\probar-postgres.ps1 tests/Feature/RouteSweepTest.php`.

### En cada cambio (GitHub Actions)

El flujo `.github/workflows/ci.yml` mantiene el job `pruebas` con SQLite y añade `pruebas-postgres`: levanta un servicio PostgreSQL 16 con la base vacía `garageos_test`, ejecuta `php artisan migrate --force` desde cero y pasa toda la suite de PHP contra esa base. Así los fallos que solo salen en PostgreSQL (orden de resultados, `LIKE` sensible a mayúsculas, booleanos, agrupaciones o SQL crudo) se detectan antes de desplegar.

Las búsquedas de texto usan `App\Support\SearchText`, que pasa a minúsculas y quita las tildes en ambos lados de la comparación para que funcionen igual en SQLite y en PostgreSQL.

## Migraciones

- `enum()` se convierte a PostgreSQL `ENUM types` nativamente
- `json()` usa `JSONB` automáticamente
- `year()` funciona via `integer`
- Full-text search disponible con `to_tsvector`/`tsquery`
