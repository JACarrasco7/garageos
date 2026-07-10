# Plan de Expansión de Base de Datos de Vehículos

## 🎯 Objetivo
Expandir el dataset curado de vehículos para incluir múltiples marcas con datos históricos completos, validaciones de coherencia y relaciones entre componentes.

---

## 📊 Estado Actual

**✅ Completado:**
- Dataset Volkswagen (15 modelos, 36 generaciones, 124 motores, 176 acabados)
- Sistema de validación de combinaciones imposibles
- API para consulta de datos estructurados
- Comando Artisan para generación de dataset

---

## 🚀 Fase 1: Preparación de Base de Datos (1-2 días)

### 1.1 Estructura Mejorada del JSON

**Objetivo:** Mejorar la estructura para soportar múltiples marcas eficientemente.

```json
{
  "metadata": {
    "version": "2.0",
    "last_updated": "2026-07-09",
    "total_brands": 1,
    "total_models": 15,
    "total_generations": 36,
    "total_engines": 124
  },
  "brands": {
    "Volkswagen": {
      "info": {
        "country": "Germany",
        "founded": 1937,
        "logo_url": null,
        "popular_models": ["Golf", "Polo", "Passat"],
        "special_notes": "Largest German automaker"
      },
      "models": {
        "Golf": {
          // estructura actual mejorada
        }
      }
    },
    "BMW": {},
    "Mercedes-Benz": {}
  },
  "relationships": {
    "shared_platforms": {},
    "shared_engines": {},
    "competitor_models": {}
  },
  "validation_rules": {
    "global": {},
    "per_brand": {}
  }
}
```

### 1.2 Sistema de Versionado del Dataset

**Tareas:**
- [ ] Crear `database/json/vehicle_database_v1.0.json` (backup actual)
- [ ] Implementar sistema de versionado en `EnhancedVehicleDatabase`
- [ ] Crear comando `php artisan vehicles:backup-database`
- [ ] Crear comando `php artisan vehicles:restore-database --version=1.0`

---

## 🌍 Fase 2: Investigación y Recopilación de Datos (3-4 días por marca)

### 2.1 Lista Prioritaria de Marcas

**🔥 Prioridad Alta (España):**
1. **Seat** - Marca española, alta relevancia local
2. **Renault** - Muy popular en España
3. **Peugeot** - Alta cuota de mercado
4. **Citroën** - Presencia fuerte en España
5. **Ford** - Modelo Fiesta muy común

**🔥 Prioridad Media:**
6. **BMW** - Segmento premium
7. **Mercedes-Benz** - Segmento premium
8. **Audi** - Segmento premium
9. **Opel** - Presencia europea
10. **Toyota** - Alta fiabilidad

**📊 Prioridad Baja (futura):**
11. Hyundai, Kia, Nissan, Mazda, Suzuki

### 2.2 Proceso de Investigación por Marca

**Para cada marca:**

1. **Recopilación de Información** (2-3 horas)
   - [ ] Wikipedia oficial (en/es)
   - [ ] Sitio web oficial del fabricante
   - [ ] Fichas técnicas de modelos populares
   - [ ] Foros de entusiastas (Forocoches, etc.)

2. **Lista de Modelos a Incluir** (1 hora)
   - [ ] Modelos históricos relevantes (últimos 20 años)
   - [ ] Modelos actuales en venta
   - [ ] Modelos especiales/edición limitada

3. **Extracción de Datos por Modelo** (4-6 horas)
   - [ ] Generaciones con años exactos
   - [ ] Códigos de tipo/chasis
   - [ ] Plataformas utilizadas
   - [ ] Motores (cilindrada, tipo, potencia)
   - [ ] Niveles de acabado/especificaciones
   - [ ] Restricciones de combinación

4. **Validación de Datos** (1-2 horas)
   - [ ] Verificar coherencia temporal (motores no posteriores a años)
   - [ ] Verificar combinaciones imposibles (ej: diesel deportivo antiguo)
   - [ ] Cross-reference con múltiples fuentes

### 2.3 Fuentes de Información

**Primarias:**
- Wikipedia (en/es/de/it)
- Sitios oficiales de fabricantes
- Fichas técnicas de dealership

**Secundarias:**
- Forocoches
- Motorpasión
- Coches.net
- AutoScout24

---

## 🏗️ Fase 3: Automatización y Herramientas (2-3 días)

### 3.1 Scraper Mejorado de Wikipedia

**Mejoras:**
- [ ] Soporte para múltiples idiomas (en/es/de/it)
- [ ] Extracción de tablas de especificaciones
- [ ] Detección de generaciones mediante headers
- [ ] Validación de datos cruzados
- [ ] Sistema de reintentos para páginas bloqueadas

**Comando:** `php artisan vehicles:scrape-wikipedia-brand --brand=BMW --lang=de`

### 3.2 Herramienta de Validación Interactiva

**Comando:** `php artisan vehicles:validate-database --interactive`

**Funcionalidades:**
- [ ] Detección de inconsistencias
- [ ] Verificación de combinaciones imposibles
- [ ] Alertas de datos faltantes
- [ ] Estadísticas de calidad de datos

### 3.3 Sistema de Merge de Fuentes

**Objetivo:** Combinar datos de múltiples fuentes

```php
// Datos de Wikipedia
$wikiData = $this->scraper->scrapeBrand($brand);

// Datos de API externa
$apiData = $this->externalApi->fetchBrandData($brand);

// Datos manuales (curados)
$manualData = $this->loadManualData($brand);

// Merge inteligente con prioridades
$mergedData = $this->mergeData($wikiData, $apiData, $manualData);
```

---

## 📚 Fase 4: Documentación y Estándares (1 día)

### 4.1 Documento de Estándares de Datos

**Crear:** `docs/vehicle-data-standards.md`

**Contenido:**
- [ ] Formato de motores (cilindrada, potencia, tipo)
- [ ] Nomenclatura de generaciones (Mk1, Mk2, G1, G2, etc.)
- [ ] Formato de códigos de tipo (VW: 1K, BMW: E21, etc.)
- [ ] Lista de tipos de combustible normalizados
- [ ] Formato de rangos de potencia
- [ ] Nomenclatura de acabados (global por marca)
- [ ] Reglas de validación por marca

### 4.2 Plantilla para Nuevas Marcas

**Crear:** `database/json/brand_template.json`

**Contenido:**
```json
{
  "BrandName": {
    "info": {
      "country": "Country",
      "founded": 1900,
      "logo_url": null,
      "popular_models": [],
      "special_notes": ""
    },
    "models": {
      "ModelName": {
        "name": "Model Name",
        "description": "Brief description",
        "generations": [
          {
            "name": "Gen1",
            "also_known_as": "G1",
            "years": {"start": 2000, "end": 2005},
            "type_codes": ["CODE1", "CODE2"],
            "platforms": ["PLATFORM1"],
            "engines": [],
            "trims": [],
            "validation_rules": {}
          }
        ],
        "common_trims": [],
        "common_engines": [],
        "validation_rules": {
          "max_displacement": 5.0,
          "min_displacement": 0.8,
          "invalid_combinations": []
        },
        "special_notes": ""
      }
    }
  }
}
```

---

## 🔄 Fase 5: Implementación Iterativa (3-4 semanas)

### 5.1 Plan de Implementación por Marca

**Semana 1: Grupo España (Prioridad Alta)**
- [ ] **Lunes-Miércoles:** Seat + validaciones específicas
- [ ] **Jueves:** Renault
- [ ] **Viernes:** Peugeot

**Semana 2: Grupo España Continuación**
- [ ] **Lunes:** Citroën
- [ ] **Martes:** Ford
- [ ] **Miércoles-Viernes:** Testing, validación cross-marca

**Semana 3: Grupo Premium**
- [ ] **Lunes-Miércoles:** BMW
- [ ] **Jueves-Viernes:** Mercedes-Benz

**Semana 4: Finalización**
- [ ] **Lunes:** Audi
- [ ] **Martes:** Opel
- [ ] **Miércoles:** Toyota
- [ ] **Jueves-Viernes:** Integración, testing, documentación

### 5.2 Checklist por Marca

**Para cada marca nueva:**

**Preparación:**
- [ ] Crear plantilla desde `brand_template.json`
- [ ] Definir estándares de nomenclatura específicos
- [ ] Identificar fuentes de datos principales

**Recopilación:**
- [ ] Ejecutar scraper de Wikipedia
- [ ] Manual review de datos extraídos
- [ ] Cross-reference con fuentes secundarias
- [ ] Añadir datos manuales faltantes

**Validación:**
- [ ] Validar coherencia temporal
- [ ] Verificar combinaciones de motores
- [ ] Check de códigos de tipo únicos
- [ ] Test con casos reales conocidos

**Integración:**
- [ ] Añadir al dataset principal
- [ ] Actualizar metadata
- [ ] Crear backup pre-integración
- [ ] Test de API endpoints

**Documentación:**
- [ ] Añadir notas especiales de la marca
- [ ] Documentar validaciones específicas
- [ ] Actualizar lista de modelos populares
- [ ] Crear ejemplos de uso

---

## 🧪 Fase 6: Testing y Validación (1 semana)

### 6.1 Suite de Tests Automatizados

**Crear:** `tests/Feature/VehicleDatabaseTest.php`

**Tests:**
```php
public function test_volkswagen_data_structure()
public function test_engine_validation_for_corrado()
public function test_no_invalid_combinations_in_database()
public function test_generation_year_ranges_are_valid()
public function test_engine_displacement_is_realistic()
public function test_trim_levels_are_unique_per_generation()
public function test_cross_brand_engine_validation()
public function test_api_endpoints_return_valid_data()
```

### 6.2 Validación Manual

**Casos de prueba:**
- [ ] Seat Ibiza 1.9 TDI (debe estar disponible)
- [ ] BMW M3 diesel (no debe estar disponible)
- [ ] Renault Clio V6 (validar potencia y generación)
- [ ] Ford Fiesta 2023 (validar datos actuales)
- [ ] Toyota Prius híbrido (validar motor eléctrico)

### 6.3 Validación Cross-Marca

**Chequeos:**
- [ ] Motores compartidos entre marcas (ej: PSA)
- [ ] Plataformas comunes (ej: MQB)
- [ ] Competidores directos (Golf vs Focus)
- [ ] Nomenclatura consistente

---

## 📖 Fase 7: Documentación de Usuario (1 día)

### 7.1 Guía de Uso del Dataset

**Crear:** `docs/vehicle-database-usage.md`

**Contenido:**
- [ ] Cómo consultar datos vía API
- [ ] Cómo usar el comando de scraping
- [ ] Cómo añadir una nueva marca manualmente
- [ ] Cómo extender el dataset
- [ ] Ejemplos de integración con el wizard de vehículos

### 7.2 API Reference

**Crear:** `docs/vehicle-database-api.md`

**Endpoints documentados:**
- `GET /database/brands`
- `GET /database/{brand}/models`
- `GET /database/{brand}/{model}/generations`
- `GET /database/{brand}/{model}/{generation}/engines`
- `POST /database/{brand}/{model}/validate-engine`

---

## 🎓 Fase 8: Mantenimiento y Mejoras Continuas

### 8.1 Sistema de Actualización Automática

**Cron Job Mensual:**
```php
// app/Console/Kernel.php
$schedule->command('vehicles:check-database-updates')->monthly();
```

**Funcionalidades:**
- [ ] Verificar si hay nuevos modelos en Wikipedia
- [ ] Alertar de posibles actualizaciones
- [ ] Sugerir revisión de datos antiguos

### 8.2 Sistema de Feedback de Usuarios

**Tarea futura:**
- [ ] Endpoints para reportar datos incorrectos
- [ ] Queue para procesar sugerencias
- [ ] Sistema de aprobación manual
- [ ] Validación de datos enviados por usuarios

---

## 📊 Métricas de Éxito

**KPIs a medir:**
- [ ] Cobertura del mercado español (>80% de vehículos comunes)
- [ ] Precisión de validaciones (>95% sin falsos positivos)
- [ ] Velocidad de respuesta API (<200ms promedio)
- [ ] Cobertura de tests (>90% del código)
- [ ] Documentación completa (todos los endpoints documentados)

---

## 🚨 Riesgos y Mitigaciones

### 8.1 Riesgos Identificados

**1. Calidad de datos inconsistentes**
- **Mitigación:** Sistema de validación robusto + revisión manual
- **Backup:** Tests automatizados + validación cruzada

**2. Bloqueo de scrapers por Wikipedia**
- **Mitigación:** Múltiples proxies + headers aleatorios + delays
- **Backup:** Datos manuales curados como fallback

**3. Errores en relaciones entre componentes**
- **Mitigación:** Validación de coherencia temporal + motorización
- **Backup:** Tests de casos edge conocidos

**4. Escalabilidad del dataset**
- **Mitigación:** Estructura optimizada + caché de queries frecuentes
- **Backup:** Sistema de paginación en API

### 8.2 Plan de Contingencia

**Si scraping falla:**
1. Usar fuentes alternativas (APIs externas)
2. Entrada manual de datos prioritarios
3. Comunidad para completar datos faltantes

**Si dataset crece demasiado:**
1. Implementar sistema de caché inteligente
2. Dividir dataset por marca/archivo
3. Optimizar queries y estructuras

---

## 🎯 Hitos y Plazos

**Mes 1:**
- ✅ Volkswagen completado
- [ ] Seat + Renault + Peugeot
- [ ] Herramientas de scraping mejoradas

**Mes 2:**
- [ ] Citroën + Ford + BMW
- [ ] Sistema de validación cross-marca
- [ ] Suite de tests completa

**Mes 3:**
- [ ] Mercedes + Audi + Opel + Toyota
- [ ] Documentación completa
- [ ] Sistema de mantenimiento automático

**Mes 4+ (futuro):**
- [ ] Marcas asiáticas (Hyundai, Kia, Nissan)
- [ ] Marcas americanas (Chevrolet, Ford US)
- [ ] Sistema de feedback de usuarios

---

## 📋 Checklist de Implementación

**Próximos pasos inmediatos:**
- [ ] Mejorar estructura JSON con metadata
- [ ] Crear plantilla para nuevas marcas
- [ ] Implementar sistema de versionado
- [ ] Comenzar investigación de Seat (primera marca nueva)
- [ ] Crear comandos de backup/restore

**Esta semana:**
- [ ] Completar investigación de Seat
- [ ] Implementar validaciones específicas Seat
- [ ] Testing cross-marca (Seat vs VW)
- [ ] Documentar proceso para replicación

**Este mes:**
- [ ] Completar Grupo España (5 marcas)
- [ ] Implementar primera marca premium (BMW)
- [ ] Suite de tests básicos
- [ ] Documentación inicial

---

## 📚 Referencias y Recursos

**Documentación existente:**
- `/memories/repo/vehicle-database-implementation.md`
- `app/Services/EnhancedVehicleDatabase.php`
- `database/json/vehicle_database.json`

**Herramientas:**
- Scraper Wikipedia (`WikipediaVehicleScraper`)
- Enhanced database service (`EnhancedVehicleDatabase`)
- API endpoints (`VehicleDatabaseController`)

**Archivos a crear:**
- `docs/vehicle-data-standards.md`
- `docs/vehicle-database-usage.md`
- `docs/vehicle-database-api.md`
- `database/json/brand_template.json`

---

*Última actualización: 2026-07-09*
*Versión: 1.0*
