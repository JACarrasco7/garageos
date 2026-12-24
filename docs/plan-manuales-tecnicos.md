# 📚 Plan de Integración de Manuales y Datos Técnicos
## Objetivo: Base de datos de referencia con manuales, diagramas y procedimientos

---

## 🔍 Fuentes Investigadas

### Manuales y Diagramas GRATIS

| Fuente | Tipo | API | Datos Disponibles |
|---|---|---|---|
| **todomecanica.com** | Web scraping | ❌ No | Manuales PDF, diagramas eléctricos, esquemas |
| **manualesdemecanico.com** | Web scraping | ❌ No | Manuales de taller, esquemas eléctricos |
| **startmycar.com** | Web scraping | ❌ No | Manuales, diagramas fusibles, guías mantenimiento |
| **carcarekiosk.com** | Web scraping | ❌ No | Videos reparación, manuales, diagramas |
| **ALLDATA DIY** | Pago | ❌ No | Manuales OEM, wiring diagrams, TSBs, DTCs |
| **Mitchell1** | Pago | ✅ Sí | Manuales, estimación, diagramas |
| **AutoZone** | Limitado | ❌ No | Manuales básicos (muchos retirados) |

### APIs de Datos Técnicos (Recomendadas)

| API | Precio | Datos | Uso |
|---|---|---|---|
| **Auto-Data.net** | A medida | 55K+ specs, 376 marcas | Dimensiones, motor, transmisión, frenos |
| **Car2DB** | $199/mes | 109K+ vehículos, 80+ specs | Specs completas, equipamiento |
| **Auto.dev** | $0-599/mes | VIN, specs, equipment | Specs técnicas, colores, opciones |
| **Mitchell** | $500+/mes | Manuales, diagramas | Manuales profesionales |

---

## 📋 Fase 1: Estructura de Datos para Manuales

### Nueva estructura JSON

```json
{
  "Ford": {
    "Focus": {
      "name": "Focus",
      "manuals": {
        "owner_manual": {
          "url": "https://manuales.todomecanica.com/ford/focus/2024.pdf",
          "pages": 250,
          "language": "es"
        },
        "service_manual": {
          "url": "https://manuales.todomecanica.com/ford/focus/service/2024.pdf",
          "pages": 800,
          "language": "es"
        },
        "wiring_diagrams": {
          "url": "https://startmycar.com/ford/focus/2024/wiring",
          "type": "interactive"
        }
      },
      "maintenance": {
        "intervals": {
          "oil_change": "10000 km",
          "oil_change_months": "12",
          "air_filter": "20000 km",
          "fuel_filter": "60000 km",
          "spark_plugs": "100000 km"
        },
        "procedures": [
          {
            "name": "Cambio de aceite",
            "difficulty": "Easy",
            "time_minutes": 30,
            "tools_required": ["Llave 17mm", "Filtro 5W30"],
            "video_url": "https://carcarekiosk.com/ford/focus/oil-change"
          }
        ]
      },
      "diagrams": {
        "fuse_box": {
          "url": "https://startmycar.com/ford/focus/fusebox",
          "image": "https://carcarekiosk.com/images/ford-focus-fusebox.png"
        },
        "engine_bay": {
          "url": "https://manualesdemecanico.com/ford/focus/engine-bay",
          "image": null
        }
      },
      "parts": {
        "oem_numbers": {
          "oil_filter": "Ford FL-500S",
          "air_filter": "Ford FA-1874",
          "brake_pads_front": "Ford BR12345"
        }
      }
    }
  }
}
```

---

## 🛠️ Fase 2: Scripts de Integración

### Script 1: `scrape_manuales_todomecanica.cjs`

```javascript
// Scraping de todomecanica.com
// - Buscar manuales por marca/modelo
// - Descargar URLs de PDFs
// - Extraer diagramas eléctricos
// - Guardar en database/json/manuals/
```

### Script 2: `scrape_startmycar.cjs`

```javascript
// Scraping de startmycar.com
// - Diagramas de fusibles
// - Guías de mantenimiento
// - Videos de reparación
// - Procedimientos paso a paso
```

### Script 3: `scrape_carcarekiosk.cjs`

```javascript
// Scraping de carcarekiosk.com
// - Videos tutoriales
// - Diagramas técnicos
// - Procedimientos de reparación
```

---

## 📊 Fase 3: Priorización de Marcas

### Prioridad Alta (más demandadas en España)

| Marca | Manuales | Diagramas | Videos |
|---|---|---|---|
| **Ford** | ✅ | ✅ | ✅ |
| **Toyota** | ✅ | ✅ | ✅ |
| **Volkswagen** | ✅ | ✅ | ✅ |
| **BMW** | ✅ | ✅ | ✅ |
| **Mercedes-Benz** | ✅ | ✅ | ✅ |
| **Audi** | ✅ | ✅ | ✅ |
| **Renault** | ✅ | ✅ | ✅ |
| **Peugeot** | ✅ | ✅ | ✅ |
| **Seat** | ✅ | ✅ | ✅ |
| **Skoda** | ✅ | ✅ | ✅ |

### Prioridad Media

| Marca | Manuales | Diagramas | Videos |
|---|---|---|---|
| **Honda** | ✅ | ✅ | ✅ |
| **Nissan** | ✅ | ✅ | ✅ |
| **Hyundai** | ✅ | ✅ | ✅ |
| **Kia** | ✅ | ✅ | ✅ |
| **Mazda** | ✅ | ✅ | ✅ |
| **Mitsubishi** | ✅ | ✅ | ✅ |
| **Suzuki** | ✅ | ✅ | ✅ |
| **Fiat** | ✅ | ✅ | ✅ |
| **Citroën** | ✅ | ✅ | ✅ |
| **Opel** | ✅ | ✅ | ✅ |

### Prioridad Baja (marcas premium/lujo)

| Marca | Manuales | Diagramas | Videos |
|---|---|---|---|
| **Ferrari** | ⚠️ | ⚠️ | ⚠️ |
| **Lamborghini** | ⚠️ | ⚠️ | ⚠️ |
| **Porsche** | ⚠️ | ⚠️ | ⚠️ |
| **Maserati** | ⚠️ | ⚠️ | ⚠️ |
| **Bentley** | ⚠️ | ⚠️ | ⚠️ |
| **Rolls-Royce** | ⚠️ | ⚠️ | ⚠️ |
| **McLaren** | ⚠️ | ⚠️ | ⚠️ |
| **Aston Martin** | ⚠️ | ⚠️ | ⚠️ |

---

## 🔄 Fase 4: Pipeline de Integración

```
1. Scraping → todomecanica.com → URLs de manuales
2. Scraping → startmycar.com → Diagramas fusibles
3. Scraping → carcarekiosk.com → Videos tutoriales
4. API → Auto-Data.net → Specs técnicas detalladas
5. API → Auto.dev → OEM build data
6. Consolidar → Unificar en estructura JSON
7. Validar → Verificar URLs accesibles
8. Cache → Guardar copias locales de PDFs
```

---

## 📈 KPIs de Progreso

| KPI | Objetivo |
|---|---|
| Marcas con manuales | 50/55 |
| Marcas con diagramas | 50/55 |
| Marcas con videos | 30/55 |
| Total procedimientos | 500+ |
| Total videos | 1000+ |

---

## 💰 Costos Estimados

| Servicio | Costo | Justificación |
|---|---|---|
| Auto-Data.net | $50-200/mes | Specs técnicas completas |
| Car2DB | $199/mes | Datos de equipamiento |
| Mitchell1 | $500+/mes | Manuales OEM profesionales |
| **Total estimado** | **$750/mes** | Solo si se requiere datos OEM |

---

## 📁 Estructura de Archivos

```
database/
  json/
    manuals/
      ford_manuals.json
      toyota_manuals.json
      ...
    procedures/
      oil_change.json
      brake_service.json
      ...
  manuals/
    pdfs/
      ford/
        focus/
          owner_manual.pdf
          service_manual.pdf
    diagrams/
      ford/
        focus/
          fuse_box.png
          wiring_diagram.pdf
```

---

## 🚀 Próximos Pasos Inmediatos

1. **Crear scripts de scraping** para todomecanica/startmycar/carcarekiosk
2. **Obtener API keys** de Auto-Data.net y Car2DB
3. **Crear estructura JSON** para manuales y procedimientos
4. **Integrar con EnhancedVehicleDatabase**
5. **Crear endpoints API** para servir datos de manuales
