# Mantenimiento

Actualizado: 01/01/2027. Marca las casillas cada vez que lo hagas. Si algo falla, anótalo en [CAMBIOS.md](CAMBIOS.md) y, si es una decisión, en [DECISIONES.md](DECISIONES.md).

## Cada semana

- [ ] Abrir https://garaje-os.on-forge.com/up (la prueba de salud) y comprobar que responde bien.
- [ ] Abrir la portada, el inicio de sesión y «Ayuda».
- [ ] Mirar `storage/logs/laravel.log` y `storage/logs/seguridad-*.log` por si hay errores o accesos raros.
- [ ] Comprobar que la cola está viva y sin trabajos fallidos (`php artisan queue:failed`).
- [ ] Comprobar que el cron se está ejecutando (avisos, recordatorios y copias de los últimos días).
- [ ] Ver que existe la copia de seguridad de ayer y que no ha llegado aviso de fallo. En producción no se puede comprobar desde el repositorio: hay que mirar el disco de `BACKUP_DISKS` o el panel de Forge.
- [ ] Revisar el consumo de IA (`php artisan documentos:estado` o el panel de OpenRouter y DeepSeek) y el saldo.
- [ ] Revisar denuncias del foro, del club y de talleres, y el formulario de contacto.
- [ ] Anotar en [CAMBIOS.md](CAMBIOS.md) lo que se haya tocado.

## Cada mes

- [ ] Actualizar dependencias y revisar vulnerabilidades: `composer audit` y `npm audit`. No está automatizado en el servidor.
- [ ] Revisar los avisos de dependencias pendientes (por ejemplo, saltos mayores que no se han hecho todavía).
- [ ] Probar que se puede recuperar una copia: en local, `php scripts/probar-copia.php` (restaura en una base vacía la última copia `.dump` de `app:migrate-local` o el `.zip` de `backup:run` y comprueba tablas y usuarios); en producción, revisar que la copia se descarga y restaurarla siguiendo [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md).
- [ ] Revisar el espacio en disco del servidor y la limpieza de copias (máximo 5.000 MB).
- [ ] Revisar los costes del mes: Forge, Brevo, APIVehiculo, OpenRouter, DeepSeek, Stripe y los que se añadan. [por decidir] el presupuesto mensual.
- [ ] Revisar la entrega de correo de Brevo (rebotes, quejas y límites).
- [ ] Revisar los textos de privacidad y condiciones con un profesional y actualizar [PRIVACIDAD-REGISTRO.md](PRIVACIDAD-REGISTRO.md) si cambia algún tratamiento.
- [ ] Revisar los plazos de conservación (`config/retention.php`) y que `privacy:purge` borra lo que toca.
- [ ] Revisar el embudo semanal del panel de administrador (altas, coches, trabajos y enlaces compartidos) para seguir [LANZAMIENTO.md](LANZAMIENTO.md). La vuelta al mes no se mide: [por decidir] cómo hacerlo.
- [ ] Revisar la lista de mejoras y poner fecha a la siguiente revisión del resultado esperado de la etapa 1.

## Cuando se cambie algo

- [ ] Pasar las pruebas y el formato antes de subir (ver [DESPLIEGUE.md](DESPLIEGUE.md)).
- [ ] Si cambia una pantalla o un texto de uso, actualizar a la vez [MANUAL.md](MANUAL.md) o [PREGUNTAS.md](PREGUNTAS.md) y la página «Ayuda».
- [ ] Si cambia un plazo, un proveedor o un permiso, actualizar [PRIVACIDAD-REGISTRO.md](PRIVACIDAD-REGISTRO.md) y [SEGURIDAD-E-INCIDENTES.md](SEGURIDAD-E-INCIDENTES.md).
- [ ] Anotar el cambio en [CAMBIOS.md](CAMBIOS.md) y la decisión en [DECISIONES.md](DECISIONES.md).
