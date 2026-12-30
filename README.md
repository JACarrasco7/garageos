# GarageOS

App web para llevar el historial de tus coches: apuntas los trabajos y guardas las facturas, recibes avisos de mantenimiento, ITV y seguro, y enseñas el historial con un enlace cuando vendes. También tiene foro, club, rutas, quedadas, talleres y guías.

- **Web publicada:** https://garaje-os.on-forge.com (Laravel Forge y PostgreSQL).
- **Código:** GitHub privado `JACarrasco7/garageos`, rama `master`. El despliegue se hace al subir a `master`.
- **Stack:** PHP 8.4+, Laravel 13, Inertia 3, Vue 3.5, TypeScript, Tailwind CSS 4, shadcn-vue, PostgreSQL, Pest y Vite.
- **Correo:** Brevo. **Matrícula y bastidor:** APIVehiculo. **Lectura con IA:** OpenRouter y DeepSeek.

## Documentación

- [Índice de documentación](docs/README.md) (cada documento marcado como vigente o antiguo).
- [Ficha del proyecto y 12 etapas](docs/proyecto/FICHA.md).
- [Despliegue, copias y marcha atrás](docs/proyecto/DESPLIEGUE.md).
- [Seguridad e incidentes](docs/proyecto/SEGURIDAD-E-INCIDENTES.md).
- [Privacidad y registro de tratamientos](docs/proyecto/PRIVACIDAD-REGISTRO.md).
- [Manual de uso](docs/proyecto/MANUAL.md) y [preguntas frecuentes](docs/proyecto/PREGUNTAS.md).
- [Mantenimiento](docs/proyecto/MANTENIMIENTO.md), [decisiones](docs/proyecto/DECISIONES.md) y [cambios](docs/proyecto/CAMBIOS.md).
- [Marca](docs/proyecto/MARCA.md), [lanzamiento](docs/proyecto/LANZAMIENTO.md) y [temas de foro](docs/proyecto/TEMAS-FORO.md).

## Desarrollo local

La guía de arranque está en [docs/setup/LARAGON.md](docs/setup/LARAGON.md) (Laragon + PostgreSQL). Resumen:

```powershell
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
npm run dev
```

Pruebas y formato:

```bash
./vendor/bin/pint --test
php artisan test
npm test
npm run build
```

Licencia propietaria. Todos los derechos reservados.
