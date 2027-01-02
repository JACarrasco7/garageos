# Ficha del proyecto GarageOS

Actualizada: 01/01/2027. Sigue las 12 etapas de [la base del proyecto](../BASE_PROYECTOS.md).

> Todo lo que aparece como **[por decidir]** falta por decidir. Lo marcado como **propuesta** o **suposición** no se ha validado con usuarios.

## Datos básicos

| Campo | Estado |
|---|---|
| Problema | Al vender un coche no se puede enseñar de forma clara lo que se le ha hecho. |
| Para quién | Particular que cuida su coche y aficionados. Talleres como segunda parte. |
| Quién paga | [por decidir]. Precios y planes aparcados. |
| Cómo sabré que funciona | Propuesta (sin validar): a 60 días de abrirlo, 20 coches reales y 10 con 3 o más trabajos apuntados. Si no se llega, preguntar a quienes lo dejaron y cambiar el alta antes de construir más. |
| Primera versión | GarageOS 1.0. Ver «Qué hace hoy». |
| Fuera de alcance | Cobros y planes (aparcados). Compraventa e importación (aparcadas). Anunciar coches: pendiente de decidir por los pagos. [por decidir] el resto. |
| Tecnología | PHP 8.4+, Laravel 13, Inertia 3, Vue 3.5, Tailwind 4, shadcn-vue, PostgreSQL, Pest y Vite. |
| Código | GitHub privado `JACarrasco7/garageos`, rama `master`. |
| Servidor | Laravel Forge → https://garaje-os.on-forge.com, con PostgreSQL. El despliegue se hace al subir a `master`. |
| Servicios externos | Brevo (correo), APIVehiculo (matrícula y bastidor), OpenRouter y DeepSeek (lectura de documentos y facturas con IA), OpenStreetMap (mapas), Google Places (reseñas, opcional), Stripe (cobros, aparcado), Sentry (errores, si está configurado); avisos en el móvil por Web Push del propio navegador (sin Firebase, si está configurado). |
| Datos personales | Cuenta, matrículas y bastidores, facturas, documentos y fotos, kilómetros, contenido de comunidad y ubicación al usar mapas o rutas. Hoy se guardan en el servidor de producción. |
| Responsable de datos | Decidido y configurado en el servidor con `LEGAL_CONTROLLER_NAME` y `LEGAL_CONTROLLER_EMAIL`; las páginas legales lo leen de `config/app.php`. Ver [PRIVACIDAD-REGISTRO.md](PRIVACIDAD-REGISTRO.md). |
| Contacto de incidentes | [por decidir]. |
| Riesgo principal | Que nadie apunte los trabajos con constancia. |
| Etapa actual | 9 Pruebas (1.0 en pruebas), 11 Marketing (empezado) y 12 Medir y mantener (en marcha: medición propia sin cookies hecha). |
| Siguiente paso | Que lo prueben 3 personas con su coche. |

## Qué hace hoy

Probado a mano en local:

- Crear cuenta, entrar y salir; alta de coche con matrícula, marca, modelo, año y motor.
- Apuntar trabajos y facturas, historial, gastos, documentos, plan de mantenimiento, avisos y kilómetros.
- Enlace para compradores y traspaso del coche al venderlo.
- Club, foro, actividad, buscador, seguir a gente, rutas y quedadas, talleres, presupuesto, importación, calculadora y ayuda.
- Compartir un coche con alguien de casa con permisos.
- Exportar los datos en un ZIP y borrar la cuenta.

Falta probar a mano: recuperar contraseña con el correo real, contestar un presupuesto desde la cuenta del taller, publicar en el club con una cuenta nueva, mensajes entre dos usuarios, fotos de quedadas, borrar la cuenta, traspaso del coche, panel de administrador y moderación, y el uso en móvil. El asistente de alta, el registro y las pantallas nuevas también están sin probar en pantalla. La accesibilidad está sin revisar.

## Las 12 etapas

| Etapa | Estado real | Qué falta |
|---|---|---|
| 1. Idea | A medias | 3 a 5 entrevistas con personas reales; resultado esperado con número validado. El de 60 días es una propuesta. |
| 2. Alcance | A medias | Fecha, horas por semana y condición de parada [por decidir]. Cerrar qué entra en la 1.0. |
| 3. Funcionamiento | A medias | Flujos principales escritos. Falta el ejemplo resuelto de vencimientos (plan de mantenimiento y avisos). |
| 4. Diseño | A medias | Tandas 7 y 8 integradas: alta por años, verificación de correo, matrícula y bastidor, y asistente. Móvil y pantallas nuevas sin probar. Accesibilidad sin revisar. |
| 5. Datos | A medias | Exportar y borrar, hechos y con pruebas. Plazos de conservación configurados en código; revisión legal pendiente. |
| 6. Arquitectura | A medias | Publicado en Forge con PostgreSQL. Entorno de pruebas separado y coste mensual [por decidir]. |
| 7. Seguridad y legal | A medias | Varias protecciones cubiertas con pruebas (ver [SEGURIDAD-E-INCIDENTES.md](SEGURIDAD-E-INCIDENTES.md)). Responsable del tratamiento decidido y configurado en el servidor. Copias locales probadas (restauración en una base vacía con comprobación de datos, ver [RESTAURAR-COPIA.md](../setup/RESTAURAR-COPIA.md)); falta probar la restauración en producción. Textos legales y de privacidad sin revisar por un profesional. Contacto de incidentes [por decidir]. |
| 8. Construcción | En marcha | Encargos por el bus: DeepSeek programa y Claude revisa. |
| 9. Pruebas | A medias | Pruebas automáticas en verde en las tandas anteriores. Recorrido manual incompleto; sin usuarios reales ni prueba de carga. |
| 10. Publicación | En marcha | Publicado en Forge con PostgreSQL. Falta salida gradual, vigilancia con avisos que lleguen a alguien y soporte ([por decidir]). Ver [DESPLIEGUE.md](DESPLIEGUE.md). |
| 11. Marketing | Empezado | Documentos de marca y lanzamiento escritos. Nada enviado ni publicado. Ver [MARCA.md](MARCA.md) y [LANZAMIENTO.md](LANZAMIENTO.md). |
| 12. Medir y mantener | En marcha | Medición propia sin cookies hecha (`app/Support/Analytics.php`, tabla `daily_events`) con embudo semanal en el panel de administrador; falta decidir cómo medir la vuelta al mes. Plan de tareas en [MANTENIMIENTO.md](MANTENIMIENTO.md). |
