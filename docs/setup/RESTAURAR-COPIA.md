# Restaurar una copia de seguridad

Actualizado: 01/01/2027. Guía paso a paso para recuperar los datos de GarageOS desde una copia. No guardes contraseñas en este documento.

## Qué copias hay y dónde están

| Copia | Cuándo se hace | Dónde está | Formato |
|---|---|---|---|
| Programada (`php artisan backup:run`) | Todos los días a las 02:00 (`routes/console.php`) | En los discos de `BACKUP_DISKS`. Por defecto `local`, que en el servidor es `storage/app/private/garageos/AAAA-MM-DD-HH-MM-SS.zip` | `.zip` con la base en `db-dumps/postgresql-garageos.sql` y los ficheros de `storage/app/private` y `storage/app/public` |
| Previa a migrar en local (`php artisan app:migrate-local`) | Antes de aplicar migraciones en el PC de desarrollo | `storage/app/private/backups-local/AAAA-MM-DD_HHMMSS.dump` | `.dump` en formato `custom` de PostgreSQL |

La limpieza (`backup:clean`, a las 03:00) borra las copias antiguas según `config/backup.php`: 7 días todas, 16 días las diarias, 8 semanas las semanales, 4 meses las mensuales y 2 años las anuales, con un máximo de 5.000 MB. La vigilancia (`backup:monitor`, a las 04:00) avisa por correo si la última copia tiene más de 1 día o se pasa de tamaño.

## Reglas antes de empezar

- **Nunca restaures directamente sobre la base en uso.** Primero en una base vacía o temporal y comprueba que tiene los datos esperados.
- **No borres ni sobrescribas** la base actual ni las copias buenas. Si la restauración falla, la copia buena tiene que seguir ahí.
- **No escribas contraseñas en la línea de comandos** (quedan en el historial). Pásalas por una variable de entorno del proceso: `PGPASSWORD` en `cmd`/PowerShell o `PGPASSWORD=... comando` en Linux.
- El script `scripts/probar-copia.php` **solo funciona en local** (`APP_ENV=local` y base en `127.0.0.1`, `localhost` o `::1`). En producción se niega a ejecutarse.
- Si la copia está cifrada (`BACKUP_ARCHIVE_PASSWORD`), descomprímela con una herramienta que pida la contraseña (por ejemplo 7-Zip o `unzip` con la opción de contraseña); no la pases en claro por la línea de comandos.

## 1. Probar una copia en local (recomendado)

Requisitos: PostgreSQL local con `psql` y `pg_restore` instalados (en `PG_DUMP_DIR` o en el `PATH`; el script también busca en `C:/laragon/bin/postgresql/*/bin` y `C:/Program Files/PostgreSQL/*/bin`). `pg_dump` hace falta para generar las copias y para la prueba automática.

```powershell
# Coge la copia local más reciente: .dump de backups-local o .zip de backup:run
php scripts/probar-copia.php

# O indica una copia concreta (.dump o .zip)
php scripts/probar-copia.php storage/app/private/backups-local/2027-01-01_180000.dump
php scripts/probar-copia.php storage/app/private/garageos/2027-01-01-18-10-36.zip
```

Qué hace:

1. Se conecta a la base de administración `postgres` con la configuración `pgsql` del proyecto (la misma del `.env` local).
2. Crea una base vacía nueva llamada `garageos_prueba_copia`. Si ya existe, se niega a tocarla.
3. Restaura la copia en esa base vacía: con `pg_restore` si es `.dump` o con `psql` si es `.zip` (saca el `.sql` a una carpeta temporal).
4. Comprueba que existen las tablas `users`, `vehicles`, `maintenance_entries` y `workshops`, y que `users` tiene filas. Enseña cuántas filas tiene cada una.
5. Borra la base temporal `garageos_prueba_copia` y los temporales al terminar, aunque falle.

Ejemplo de salida correcta:

```text
Copia restaurada: 2027-01-01-18-10-36.zip (317 KB)
Tablas: 97
  users: 10 filas
  vehicles: 9 filas
  maintenance_entries: 10 filas
  workshops: 34 filas
```

Cuándo falla (código de salida distinto de 0):

- No se ejecuta fuera del equipo local: `Solo en local.`
- La conexión no es PostgreSQL: `La comprobación solo está preparada para PostgreSQL.`
- No hay ninguna copia local o la ruta indicada no existe: `No hay ninguna copia local (.dump o .zip)...`
- Falta `pg_restore` o `psql`: `No encuentro pg_restore...` o `No encuentro psql...`
- El cliente (`pg_restore` o `psql`) es más nuevo que el servidor: `El cliente ... es más nuevo que el servidor ...`. Usa un cliente de la misma versión mayor que el servidor (o indica su carpeta en `PG_DUMP_DIR`).
- La base temporal ya existe: `La base garageos_prueba_copia ya existe; no se toca...`
- La copia no restaura o no se puede leer: mensaje de `pg_restore`/`psql` y salida con error.
- Faltan tablas o no hay usuarios: `Faltan tablas: ...`, `Tablas sin datos: users` o `La copia no tiene los datos mínimos esperados.`

La prueba automática está en `tests/Feature/ProbarCopiaTest.php`: crea una base de origen con datos, genera una copia `.dump` y otra `.zip`, las restaura en una base vacía y comprueba las filas; también prueba los casos negativos (sin datos y sin tablas). Solo se ejecuta cuando la batería corre contra PostgreSQL local (por ejemplo con `scripts\probar-postgres.ps1`); con SQLite se salta.

## 2. Restaurar a mano en local

Útil si quieres ver los datos en una base concreta. Crea una base vacía (por ejemplo `garageos_restaurada`) con el usuario de PostgreSQL del proyecto y restaura ahí:

```powershell
# 1. Pide la contraseña sin mostrarla en la línea de comandos
$env:PGPASSWORD = Read-Host "Contraseña de PostgreSQL"

# 2. Crea la base vacía (con el usuario administrador o el del proyecto si puede crear bases)
& "C:\Program Files\PostgreSQL\16\bin\psql.exe" --no-password -h 127.0.0.1 -p 5433 -U garageos -d postgres -c "CREATE DATABASE garageos_restaurada;"

# 3a. Copia .dump (formato custom): pg_restore
& "C:\Program Files\PostgreSQL\16\bin\pg_restore.exe" --no-password --exit-on-error --no-owner `
  -h 127.0.0.1 -p 5433 -U garageos -d garageos_restaurada `
  "storage\app\private\backups-local\2027-01-01_180000.dump"

# 3b. Copia .zip de backup:run: descomprime y ejecuta el SQL con psql
Expand-Archive "storage\app\private\garageos\2027-01-01-18-10-36.zip" -DestinationPath "_tmp\copia-restaurada"
& "C:\Program Files\PostgreSQL\16\bin\psql.exe" --no-password -v ON_ERROR_STOP=1 `
  -h 127.0.0.1 -p 5433 -U garageos -d garageos_restaurada `
  -f "_tmp\copia-restaurada\db-dumps\postgresql-garageos.sql"

# 4. Comprueba datos
& "C:\Program Files\PostgreSQL\16\bin\psql.exe" --no-password -h 127.0.0.1 -p 5433 -U garageos -d garageos_restaurada `
  -c "select 'users' as tabla, count(*) from users union all select 'vehicles', count(*) from vehicles union all select 'maintenance_entries', count(*) from maintenance_entries union all select 'workshops', count(*) from workshops;"

Remove-Item Env:\PGPASSWORD
```

Ajusta puerto (`5433` en este PC; en el servidor suele ser `5432`), usuario, nombres de fichero y base. Los ficheros de documentos y fotos de una copia `.zip` van dentro del mismo zip, en `private/...` y `public/...` (relativos a `storage/app`); en un zip creado en Windows pueden aparecer con su ruta completa y en Linux como `private/` y `public/`. Para una prueba local basta con la base.

## 3. Restaurar en producción paso a paso

Solo la persona responsable con acceso al servidor de Forge y a la base de PostgreSQL. Si hay dudas, avisa antes a quien decide ([SEGURIDAD-E-INCIDENTES.md](../proyecto/SEGURIDAD-E-INCIDENTES.md)).

1. **Poner la web en mantenimiento** para que no entren escrituras nuevas:
   ```bash
   php artisan down
   ```
2. **Guardar el estado actual antes de tocar nada.** Haz una copia nueva de la base:
   ```bash
   php artisan backup:run --only-db
   ```
   O, si prefieres un volcado directo:
   ```bash
   pg_dump --format=custom --no-password --host=<host> --port=<puerto> --username=<usuario> --file=antes-de-restaurar.dump <base>
   ```
   No borres ni muevas esta copia: es la marcha atrás si la restauración no sale bien.
3. **Descargar la última copia buena** del disco configurado en `BACKUP_DISKS` (o del panel de Forge) al servidor, en una carpeta de trabajo (`/tmp/restaurar` o similar). Comprueba la fecha y el tamaño:
   ```bash
   ls -lh /ruta/a/garageos/AAAA-MM-DD-HH-MM-SS.zip
   ```
4. **Descomprimir la copia** en una carpeta temporal:
   ```bash
   mkdir -p /tmp/restaurar && unzip -o /ruta/a/AAAA-MM-DD-HH-MM-SS.zip -d /tmp/restaurar
   ls /tmp/restaurar/db-dumps/
   ```
   Dentro está `db-dumps/postgresql-garageos.sql` (SQL en texto) y las carpetas `private/` y `public/` con los documentos y fotos.
5. **Crear una base vacía nueva** y restaurar ahí primero:
   ```bash
   export PGPASSWORD="$(leer la contraseña de forma segura; no la escribas en el historial)"
   createdb --host=<host> --port=<puerto> --username=<usuario> --owner=<usuario> garageos_restaurada
   psql --no-password -v ON_ERROR_STOP=1 --host=<host> --port=<puerto> --username=<usuario> \
     --dbname=garageos_restaurada --file=/tmp/restaurar/db-dumps/postgresql-garageos.sql
   ```
   Si usas una copia `.dump` (formato custom) en vez del `.sql`, restaura con:
   ```bash
   pg_restore --no-password --exit-on-error --no-owner --host=<host> --port=<puerto> \
     --username=<usuario> --dbname=garageos_restaurada /tmp/restaurar/copia.dump
   ```
6. **Comprobar los datos restaurados** antes de cambiar nada en la base de la app:
   ```bash
   psql --no-password --host=<host> --port=<puerto> --username=<usuario> --dbname=garageos_restaurada \
     -c "select 'users' as tabla, count(*) from users union all select 'vehicles', count(*) from vehicles union all select 'maintenance_entries', count(*) from maintenance_entries union all select 'workshops', count(*) from workshops;"
   ```
   Deben aparecer las tablas principales y un número de filas parecido al esperado (usuarios y coches no pueden ser cero). Si falta alguna tabla o no hay usuarios, **para**: no es una copia buena. Borra `garageos_restaurada` y repite con otra copia.
7. **Cambiar la base de la app a la restaurada**, sin borrar todavía la actual:
   ```bash
   psql --no-password --host=<host> --port=<puerto> --username=<usuario> --dbname=postgres \
     -c "select pg_terminate_backend(pid) from pg_stat_activity where datname = 'garageos' and pid <> pg_backend_pid();" \
     -c "alter database garageos rename to garageos_antes;" \
     -c "alter database garageos_restaurada rename to garageos;"
   ```
   Si el nombre de la base en el `.env` del servidor es otro, usa ese nombre. No borres `garageos_antes` hasta comprobar que la web funciona; se borra cuando se decida ([CAMBIOS.md](../proyecto/CAMBIOS.md)).
8. **Devolver los documentos y fotos**: copia el contenido de `private/` y `public/` de la copia a `storage/app/private` y `storage/app/public` del servidor, con el dueño y permisos del usuario de la web:
   ```bash
   cp -a /tmp/restaurar/private/. /ruta/app/storage/app/private/
   cp -a /tmp/restaurar/public/. /ruta/app/storage/app/public/
   chown -R <usuario-web>:<usuario-web> /ruta/app/storage/app
   ```
   Si el zip es de un Windows y trae rutas completas, busca dentro las carpetas `private` y `public` y copia solo su contenido.
9. **Quitar el mantenimiento y reiniciar la cola**:
   ```bash
   php artisan optimize:clear
   php artisan queue:restart
   php artisan up
   ```
10. **Comprobar la web** con la lista de [DESPLIEGUE.md](../proyecto/DESPLIEGUE.md) (lista de comprobación tras cada subida): `/up`, portada, entrar con una cuenta, un coche con sus trabajos, una factura o documento y un enlace para compartir.
11. **Apuntar lo hecho** en [CAMBIOS.md](../proyecto/CAMBIOS.md): fecha y hora, copia usada, qué se ha recuperado y qué se ha perdido (los cambios entre la copia y el incidente). Si afecta a datos personales, aplica el plan de [SEGURIDAD-E-INCIDENTES.md](../proyecto/SEGURIDAD-E-INCIDENTES.md).

## 4. Si la restauración falla

- La web sigue en mantenimiento y la base `garageos_antes` sigue intacta: vuelve a apuntar la app a `garageos_antes` (renombra o ajusta el `.env` del servidor) y quita el mantenimiento para volver al estado anterior.
- Anota el error completo de `psql`/`pg_restore` (sin contraseñas) y repite los pasos 5 y 6 en una base vacía nueva con otra copia. El script `scripts/probar-copia.php` no sirve en producción: se niega a ejecutarse fuera de local.
- No borres las copias que fallan hasta haber investigado por qué.

## 5. Estado comprobado

- **Configuración:** `tests/Feature/BackupConfigTest.php` comprueba las notificaciones, las rutas incluidas, el cifrado opcional y que `backup:run`, `backup:clean` y `backup:monitor` están programadas; `tests/Feature/MigrateLocalTest.php` comprueba que la copia apunta a la base en uso. El 01/01/2027 se ejecutó `php artisan backup:run` en local: volcó la base (`garageos`), comprimió base y ficheros, verificó el zip y lo copió al disco `local`.
- **Restauración local:** `scripts/probar-copia.php` restaura una copia `.dump` o `.zip` en una base vacía y comprueba datos; `tests/Feature/ProbarCopiaTest.php` lo prueba con PostgreSQL local (incluidos los casos negativos). Se ejecutó a mano con una copia `.zip` de `backup:run` y con una `.dump`: las dos restauraron las 97 tablas con sus filas.
- **Sin probar:** restaurar una copia programada en el servidor de producción. Ese paso lo tiene que hacer y anotar una persona con acceso al servidor; hasta entonces no se puede dar por buena la recuperación completa en producción ([DECISIONES.md](../proyecto/DECISIONES.md)).
