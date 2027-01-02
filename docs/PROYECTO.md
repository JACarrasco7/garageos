# GarageOS — Ficha del proyecto

> Actualizado: 2027-01-01

## Qué es

Plataforma para gestionar el coche: vehículos, mantenimientos, alertas,
documentos, identidad y marketplace. Web con Laravel + Inertia + Vue y app
móvil con Capacitor.

## Stack

- PHP 8.4, Laravel 13, Inertia 3, Vue 3.5, Tailwind 4 y shadcn-vue.
- Base de datos PostgreSQL (también en producción).
- Tests con Pest; análisis con Larastan y formato con Pint.
- Build de frontend con Vite (`npm run build`).

## Dónde está

- **Código**: GitHub `JACarrasco7/garageos`, rama principal `master`.
- **Despliegue**: Laravel Forge → https://garaje-os.on-forge.com
  (se despliega automáticamente al subir a `master`).
- **Base de datos**: PostgreSQL.
- **Correo**: Brevo.
- **Datos de vehículo**: matrícula y bastidor se consultan con APIVehículo
  para rellenar el coche automáticamente.
- **Foro**: se puede leer sin cuenta; para escribir hace falta cuenta.

## Avisos de dependencias pendientes (30/12/2026)

- `laravel/cashier` 15.8.0: aviso medio de open redirect
  (PKSA-sxtn-r4mb-ktxv) corregido solo en 16.12.0, que es un salto de
  versión mayor. Se mantiene `^15.0` a propósito; queda pendiente planificar
  ese salto.
- `lcobucci/jwt` 5.6.0: aviso medio en la verificación ECDSA
  (PKSA-gxrx-sxdy-684f), corregido en 5.6.2. Se mantiene en 5.6.0 por
  indicación del revisor para no usar 5.7.x.
- El PC no tiene la extensión `sodium`; `composer.json` la declara como
  presente en `config.platform` para que `composer install` funcione sin
  `--ignore-platform-reqs`. Los avisos en el móvil usan Web Push (ECDSA P-256 y
  cifrado AES-GCM) sobre OpenSSL, no EdDSA ni Firebase.
- `zod` 3.25.76: aviso alto (GHSA-mrhx-c7xc-m3w5) sin corrección en la rama
  3.x; el arreglo exige `zod` 4 y `@vee-validate/zod` 4.15.1 solo admite
  `zod ^3.24.0`. Se deja pendiente de un salto mayor planificado.
- `i18next` 23.16.8: aviso moderado (GHSA-6jcc-5g8w-32mx) que solo se
  corrige con `i18next` 27 (salto mayor). Se mantiene; `vue-i18n` sí se ha
  actualizado a 11.7.3 para cerrar sus avisos altos.

## Documentación relacionada

- `docs/BASE_PROYECTOS.md`: base y etapas del proyecto.
- `docs/DESIGN-SYSTEM.md`: tokens y estilo visual actuales.
- `docs/archivo/GLASS_SYSTEM_GUIDE.md`: obsoleto (solo histórico).
- `docs/setup/RESTAURAR-COPIA.md`: cómo probar y restaurar una copia de seguridad.
- `.github/workflows/ci.yml`: formato, pruebas y compilación en `master`; no despliega ni usa secretos. El despliegue real lo hace Forge.
