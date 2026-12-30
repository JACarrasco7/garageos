# GarageOS — Ficha del proyecto

> Actualizado: 2026-12-30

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

## Documentación relacionada

- `docs/BASE_PROYECTOS.md`: base y etapas del proyecto.
- `docs/DESIGN-SYSTEM.md`: tokens y estilo visual actuales.
- `docs/GLASS_SYSTEM_GUIDE.md`: obsoleto (solo histórico).
- `.github/workflows/deploy.yml`: CI manual; el despliegue real lo hace Forge.
