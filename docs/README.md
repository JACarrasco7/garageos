# Documentación de GarageOS

Índice de los documentos que hay dentro de `docs/`. Los vigentes están en su carpeta y los antiguos se guardan en `docs/archivo/`: no se borran, se conservan como referencia histórica y no deben usarse como fuente de verdad.

## Documentos del proyecto (vigentes)

| Documento | Estado | Qué es |
|---|---|---|
| [proyecto/FICHA.md](proyecto/FICHA.md) | vigente | Ficha del proyecto y estado real de las 12 etapas. |
| [proyecto/DESPLIEGUE.md](proyecto/DESPLIEGUE.md) | vigente | Subir, comprobar, volver atrás, copias, variables, cron y cola. |
| [proyecto/SEGURIDAD-E-INCIDENTES.md](proyecto/SEGURIDAD-E-INCIDENTES.md) | vigente | Qué está cubierto con su prueba, plan de incidentes y simulacro. |
| [proyecto/PRIVACIDAD-REGISTRO.md](proyecto/PRIVACIDAD-REGISTRO.md) | vigente | Registro de tratamientos y cómo atender los derechos. Pendiente de revisión profesional. |
| [proyecto/MANUAL.md](proyecto/MANUAL.md) | vigente | Manual de uso paso a paso. |
| [proyecto/PREGUNTAS.md](proyecto/PREGUNTAS.md) | vigente | 10 preguntas frecuentes. |
| [proyecto/MANTENIMIENTO.md](proyecto/MANTENIMIENTO.md) | vigente | Tareas semanales y mensuales con casillas. |
| [proyecto/DECISIONES.md](proyecto/DECISIONES.md) | vigente | Decisiones tomadas y pendientes. |
| [proyecto/CAMBIOS.md](proyecto/CAMBIOS.md) | vigente | Registro de cambios. |
| [proyecto/MARCA.md](proyecto/MARCA.md) | vigente | Cliente ideal, problema, competencia, tono y frases prohibidas. |
| [proyecto/LANZAMIENTO.md](proyecto/LANZAMIENTO.md) | vigente | Plan de 4 semanas, entrevistas y mensajes borrador. |
| [proyecto/TEMAS-FORO.md](proyecto/TEMAS-FORO.md) | vigente | 30 temas de arranque para el foro, sin publicar. |
| [BASE_PROYECTOS.md](BASE_PROYECTOS.md) | vigente | Base y las 12 etapas del ciclo de proyecto. |
| [PROYECTO.md](PROYECTO.md) | vigente | Ficha resumida actualizada el 01/01/2027. |
| [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md) | vigente | Tokens, colores y componentes actuales. |
| [SYSTEM_ROLES_SUBSCRIPTIONS.md](SYSTEM_ROLES_SUBSCRIPTIONS.md) | vigente | Roles, planes y permisos (precios aparcados). |
| [SYSTEM_ROLES_SUBSCRIPTIONS_TECHNICAL.md](SYSTEM_ROLES_SUBSCRIPTIONS_TECHNICAL.md) | vigente | Guía técnica de roles y suscripciones. |
| [apis-tecnicos.md](apis-tecnicos.md) | vigente | Referencia de APIs de datos técnicos de vehículos. |
| [scraperapi-integration.md](scraperapi-integration.md) | vigente | Documentación de la integración opcional con ScraperAPI. |

## Setup y entorno

| Documento | Estado | Qué es |
|---|---|---|
| [setup/LARAGON.md](setup/LARAGON.md) | vigente | Setup oficial en local con Laragon y PostgreSQL. |
| [setup/POSTGRESQL.md](setup/POSTGRESQL.md) | vigente | Configuración de PostgreSQL y cómo pasar la batería contra PostgreSQL local. |
| [setup/RESTAURAR-COPIA.md](setup/RESTAURAR-COPIA.md) | vigente | Pasos exactos para probar y restaurar una copia de seguridad. |

## Arquitectura

| Documento | Estado | Qué es |
|---|---|---|
| [architecture/STACK.md](architecture/STACK.md) | vigente | Stack tecnológico. |
| [architecture/MODULAR.md](architecture/MODULAR.md) | vigente | Arquitectura modular. |

## Desarrollo

| Documento | Estado | Qué es |
|---|---|---|
| [development/CONVENTIONS.md](development/CONVENTIONS.md) | vigente | Estilo y convenciones de código. Se complementa con `.ai/rules/calidad-codigo.md`. |
| [development/DEBUGGING.md](development/DEBUGGING.md) | vigente | Resolución de problemas y registros. |
| [development/GIT-WORKFLOW.md](development/GIT-WORKFLOW.md) | vigente | Flujo general de Git; los encargos del bus siguen su propio plan. |

## Móvil

| Documento | Estado | Qué es |
|---|---|---|
| [mobile/CAPACITOR.md](mobile/CAPACITOR.md) | vigente | Configuración de la app móvil con Capacitor. |

## Documentos antiguos (en docs/archivo)

Se conservan tal como estaban, sin actualizar. No son fuente de verdad.

| Documento | Estado | Qué es |
|---|---|---|
| [archivo/setup/SETUP.md](archivo/setup/SETUP.md) | antiguo | Primeros pasos con Docker Desktop; ya no es el setup oficial. |
| [archivo/setup/DOCKER.md](archivo/setup/DOCKER.md) | antiguo | Guía de Docker anterior. |
| [archivo/setup/WSL-SETUP.md](archivo/setup/WSL-SETUP.md) | antiguo | Guía de WSL y Docker anterior. |
| [archivo/architecture/DATABASE.md](archivo/architecture/DATABASE.md) | antiguo | Resumen del esquema de julio de 2026; prevalecen la base de datos y las migraciones. |
| [archivo/architecture/API.md](archivo/architecture/API.md) | antiguo | Endpoints de la primera versión, con dirección local. |
| [archivo/architecture/FRONTEND-UPDATE.md](archivo/architecture/FRONTEND-UPDATE.md) | antiguo | Plan de migración de Tailwind 3 a 4, ya terminado. |
| [archivo/architecture/PLAN.md](archivo/architecture/PLAN.md) | antiguo | Plan general de julio de 2026. |
| [archivo/modules/VEHICLE.md](archivo/modules/VEHICLE.md) | antiguo | Documentación de la primera versión del módulo Vehicle. |
| [archivo/modules/VEHICLE-IMPORT-ANALYSIS.md](archivo/modules/VEHICLE-IMPORT-ANALYSIS.md) | antiguo | Análisis del asistente de importación (aparcado). |
| [archivo/modules/VEHICLE-IMPORT-CORRECTIONS.md](archivo/modules/VEHICLE-IMPORT-CORRECTIONS.md) | antiguo | Correcciones del asistente de importación (aparcado). |
| [archivo/modules/VEHICLE-IMPORT-FLOW.md](archivo/modules/VEHICLE-IMPORT-FLOW.md) | antiguo | Flujo de importación (aparcado). |
| [archivo/modules/VEHICLE-IMPORT-GUIDE.md](archivo/modules/VEHICLE-IMPORT-GUIDE.md) | antiguo | Guía del trámite de importación (aparcado). |
| [archivo/modules/VEHICLE-IMPORT-PLAN.md](archivo/modules/VEHICLE-IMPORT-PLAN.md) | antiguo | Plan del módulo de importación (aparcado). |
| [archivo/modules/VEHICLE-IMPORT-WORKFLOW-2.0.md](archivo/modules/VEHICLE-IMPORT-WORKFLOW-2.0.md) | antiguo | Rediseño del flujo de importación (aparcado). |
| [archivo/modules/MAINTENANCE.md](archivo/modules/MAINTENANCE.md) | antiguo | Documentación de la primera versión de mantenimiento. |
| [archivo/modules/MARKETPLACE.md](archivo/modules/MARKETPLACE.md) | antiguo | Compraventa de la primera versión (aparcada). |
| [archivo/modules/DOCUMENTS.md](archivo/modules/DOCUMENTS.md) | antiguo | Habla de OCR con Tesseract; la lectura actual es con IA (OpenRouter y DeepSeek). |
| [archivo/modules/IDENTITY.md](archivo/modules/IDENTITY.md) | antiguo | Documentación de la primera versión de identidad. |
| [archivo/development/TESTING.md](archivo/development/TESTING.md) | antiguo | Habla de Pest 3; la versión actual es Pest 4. |
| [archivo/development/QUICK-START.md](archivo/development/QUICK-START.md) | antiguo | Arranque con WSL y Nginx, sustituido por Laragon. |
| [archivo/GLASS_SYSTEM_GUIDE.md](archivo/GLASS_SYSTEM_GUIDE.md) | antiguo | Sistema de cristal y paleta antigua; solo histórico. |
| [archivo/mobile/IMPLEMENTATION.md](archivo/mobile/IMPLEMENTATION.md) | antiguo | Plan de implementación móvil de una fase anterior. |
| [archivo/mobile/STATUS.md](archivo/mobile/STATUS.md) | antiguo | Estado móvil de una fase anterior. |
| [archivo/deployment/FREE-DEPLOY.md](archivo/deployment/FREE-DEPLOY.md) | antiguo | Opciones gratuitas de Render y Railway; el despliegue actual es Forge. |
| [archivo/CHEATSHEET.md](archivo/CHEATSHEET.md) | antiguo | Chuleta con comandos de Docker. |
| [archivo/audit_report.md](archivo/audit_report.md) | antiguo | Auditoría del 06/07/2026. |
| [archivo/plan/MEJORA-IMPORT-2026-07.md](archivo/plan/MEJORA-IMPORT-2026-07.md) | antiguo | Plan de mejora de importación de julio de 2026. Existe una copia `.bak`. |
| [archivo/plan-expansion-database.md](archivo/plan-expansion-database.md) | antiguo | Plan de expansión del dataset de vehículos (julio de 2026). |
| [archivo/plan-manuales-tecnicos.md](archivo/plan-manuales-tecnicos.md) | antiguo | Plan de manuales técnicos. |
| [archivo/plan-mejora-dataset-mundial.md](archivo/plan-mejora-dataset-mundial.md) | antiguo | Plan de expansión del dataset mundial (julio de 2026). |
| [archivo/vehicle-dataset-detailed-specs.md](archivo/vehicle-dataset-detailed-specs.md) | antiguo | Especificación detallada del dataset (julio de 2026). |
| [archivo/garageos-docs/README.md](archivo/garageos-docs/README.md) | antiguo | Sitio Astro/Starlight de ejemplo; no se actualiza. |

## Cómo usar esta documentación

1. Para saber qué hace la app y en qué etapa está: [proyecto/FICHA.md](proyecto/FICHA.md).
2. Para publicar, volver atrás o recuperar una copia: [proyecto/DESPLIEGUE.md](proyecto/DESPLIEGUE.md) y [setup/RESTAURAR-COPIA.md](setup/RESTAURAR-COPIA.md).
3. Para seguridad y qué hacer ante un incidente: [proyecto/SEGURIDAD-E-INCIDENTES.md](proyecto/SEGURIDAD-E-INCIDENTES.md).
4. Para datos personales y derechos: [proyecto/PRIVACIDAD-REGISTRO.md](proyecto/PRIVACIDAD-REGISTRO.md).
5. Para usar la app: [proyecto/MANUAL.md](proyecto/MANUAL.md) y [proyecto/PREGUNTAS.md](proyecto/PREGUNTAS.md).
6. Para programar: [BASE_PROYECTOS.md](BASE_PROYECTOS.md), [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md) y [development/CONVENTIONS.md](development/CONVENTIONS.md).

Si añades un documento nuevo, ponlo en este índice con su estado. Si un documento deja de ser cierto, muévelo a `docs/archivo/`, márcalo como antiguo aquí y no lo borres.
