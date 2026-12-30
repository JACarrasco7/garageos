# Documentación de GarageOS

Índice de los documentos que hay dentro de `docs/`. Cada uno va marcado como **vigente** o **antiguo**. Los antiguos no se borran: se conservan como referencia histórica y no deben usarse como fuente de verdad.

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
| [PROYECTO.md](PROYECTO.md) | vigente | Ficha resumida actualizada el 30/12/2026. |
| [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md) | vigente | Tokens, colores y componentes actuales. |
| [SYSTEM_ROLES_SUBSCRIPTIONS.md](SYSTEM_ROLES_SUBSCRIPTIONS.md) | vigente | Roles, planes y permisos (precios aparcados). |
| [SYSTEM_ROLES_SUBSCRIPTIONS_TECHNICAL.md](SYSTEM_ROLES_SUBSCRIPTIONS_TECHNICAL.md) | vigente | Guía técnica de roles y suscripciones. |
| [apis-tecnicos.md](apis-tecnicos.md) | vigente | Referencia de APIs de datos técnicos de vehículos. |
| [scraperapi-integration.md](scraperapi-integration.md) | vigente | Documentación de la integración opcional con ScraperAPI. |

## Setup y entorno

| Documento | Estado | Qué es |
|---|---|---|
| [setup/LARAGON.md](setup/LARAGON.md) | vigente | Setup oficial en local con Laragon y PostgreSQL. |
| [setup/POSTGRESQL.md](setup/POSTGRESQL.md) | vigente | Configuración de PostgreSQL. |
| [setup/SETUP.md](setup/SETUP.md) | antiguo | Primeros pasos con Docker Desktop; ya no es el setup oficial. |
| [setup/DOCKER.md](setup/DOCKER.md) | antiguo | Guía de Docker anterior. |
| [setup/WSL-SETUP.md](setup/WSL-SETUP.md) | antiguo | Guía de WSL y Docker anterior. |

## Arquitectura

| Documento | Estado | Qué es |
|---|---|---|
| [architecture/STACK.md](architecture/STACK.md) | vigente | Stack tecnológico. |
| [architecture/MODULAR.md](architecture/MODULAR.md) | vigente | Arquitectura modular. |
| [architecture/DATABASE.md](architecture/DATABASE.md) | antiguo | Resumen del esquema de julio de 2026; prevalecen la base de datos y las migraciones. |
| [architecture/API.md](architecture/API.md) | antiguo | Endpoints de la primera versión, con dirección local. |
| [architecture/FRONTEND-UPDATE.md](architecture/FRONTEND-UPDATE.md) | antiguo | Plan de migración de Tailwind 3 a 4, ya terminado. |
| [architecture/PLAN.md](architecture/PLAN.md) | antiguo | Plan general de julio de 2026. |

## Módulos

| Documento | Estado | Qué es |
|---|---|---|
| [modules/VEHICLE.md](modules/VEHICLE.md) | antiguo | Documentación de la primera versión del módulo Vehicle. |
| [modules/VEHICLE-IMPORT-ANALYSIS.md](modules/VEHICLE-IMPORT-ANALYSIS.md) | antiguo | Análisis del asistente de importación (aparcado). |
| [modules/VEHICLE-IMPORT-CORRECTIONS.md](modules/VEHICLE-IMPORT-CORRECTIONS.md) | antiguo | Correcciones del asistente de importación (aparcado). |
| [modules/VEHICLE-IMPORT-FLOW.md](modules/VEHICLE-IMPORT-FLOW.md) | antiguo | Flujo de importación (aparcado). |
| [modules/VEHICLE-IMPORT-GUIDE.md](modules/VEHICLE-IMPORT-GUIDE.md) | antiguo | Guía del trámite de importación (aparcado). |
| [modules/VEHICLE-IMPORT-PLAN.md](modules/VEHICLE-IMPORT-PLAN.md) | antiguo | Plan del módulo de importación (aparcado). |
| [modules/VEHICLE-IMPORT-WORKFLOW-2.0.md](modules/VEHICLE-IMPORT-WORKFLOW-2.0.md) | antiguo | Rediseño del flujo de importación (aparcado). |
| [modules/MAINTENANCE.md](modules/MAINTENANCE.md) | antiguo | Documentación de la primera versión de mantenimiento. |
| [modules/MARKETPLACE.md](modules/MARKETPLACE.md) | antiguo | Compraventa de la primera versión (aparcada). |
| [modules/DOCUMENTS.md](modules/DOCUMENTS.md) | antiguo | Habla de OCR con Tesseract; la lectura actual es con IA (OpenRouter y DeepSeek). |
| [modules/IDENTITY.md](modules/IDENTITY.md) | antiguo | Documentación de la primera versión de identidad. |

## Desarrollo

| Documento | Estado | Qué es |
|---|---|---|
| [development/CONVENTIONS.md](development/CONVENTIONS.md) | vigente | Estilo y convenciones de código. Se complementa con `.ai/rules/calidad-codigo.md`. |
| [development/DEBUGGING.md](development/DEBUGGING.md) | vigente | Resolución de problemas y registros. |
| [development/GIT-WORKFLOW.md](development/GIT-WORKFLOW.md) | vigente | Flujo general de Git; los encargos del bus siguen su propio plan. |
| [development/TESTING.md](development/TESTING.md) | antiguo | Habla de Pest 3; la versión actual es Pest 4. |
| [development/QUICK-START.md](development/QUICK-START.md) | antiguo | Arranque con WSL y Nginx, sustituido por Laragon. |

## Diseño, móvil y despliegue

| Documento | Estado | Qué es |
|---|---|---|
| [GLASS_SYSTEM_GUIDE.md](GLASS_SYSTEM_GUIDE.md) | antiguo | Sistema de cristal y paleta antigua; solo histórico. |
| [mobile/CAPACITOR.md](mobile/CAPACITOR.md) | vigente | Configuración de la app móvil con Capacitor. |
| [mobile/IMPLEMENTATION.md](mobile/IMPLEMENTATION.md) | antiguo | Plan de implementación móvil de una fase anterior. |
| [mobile/STATUS.md](mobile/STATUS.md) | antiguo | Estado móvil de una fase anterior. |
| [deployment/FREE-DEPLOY.md](deployment/FREE-DEPLOY.md) | antiguo | Opciones gratuitas de Render y Railway; el despliegue actual es Forge. |

## Planes y auditorías antiguas

| Documento | Estado | Qué es |
|---|---|---|
| [CHEATSHEET.md](CHEATSHEET.md) | antiguo | Chuleta con comandos de Docker. |
| [audit_report.md](audit_report.md) | antiguo | Auditoría del 06/07/2026. |
| [plan/MEJORA-IMPORT-2026-07.md](plan/MEJORA-IMPORT-2026-07.md) | antiguo | Plan de mejora de importación de julio de 2026. Existe una copia `.bak`. |
| [plan-expansion-database.md](plan-expansion-database.md) | antiguo | Plan de expansión del dataset de vehículos (julio de 2026). |
| [plan-manuales-tecnicos.md](plan-manuales-tecnicos.md) | antiguo | Plan de manuales técnicos. |
| [plan-mejora-dataset-mundial.md](plan-mejora-dataset-mundial.md) | antiguo | Plan de expansión del dataset mundial (julio de 2026). |
| [vehicle-dataset-detailed-specs.md](vehicle-dataset-detailed-specs.md) | antiguo | Especificación detallada del dataset (julio de 2026). |
| [garageos-docs/README.md](garageos-docs/README.md) | antiguo | Sitio Astro/Starlight de ejemplo; no se actualiza. |

## Cómo usar esta documentación

1. Para saber qué hace la app y en qué etapa está: [proyecto/FICHA.md](proyecto/FICHA.md).
2. Para publicar, volver atrás o recuperar una copia: [proyecto/DESPLIEGUE.md](proyecto/DESPLIEGUE.md).
3. Para seguridad y qué hacer ante un incidente: [proyecto/SEGURIDAD-E-INCIDENTES.md](proyecto/SEGURIDAD-E-INCIDENTES.md).
4. Para datos personales y derechos: [proyecto/PRIVACIDAD-REGISTRO.md](proyecto/PRIVACIDAD-REGISTRO.md).
5. Para usar la app: [proyecto/MANUAL.md](proyecto/MANUAL.md) y [proyecto/PREGUNTAS.md](proyecto/PREGUNTAS.md).
6. Para programar: [BASE_PROYECTOS.md](BASE_PROYECTOS.md), [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md) y [development/CONVENTIONS.md](development/CONVENTIONS.md).

Si añades un documento nuevo, ponlo en este índice con su estado. Si un documento deja de ser cierto, márcalo como antiguo; no lo borres.
