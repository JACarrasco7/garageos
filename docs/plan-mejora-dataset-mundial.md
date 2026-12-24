# 🚗 Plan de Expansión Masiva del Dataset de Vehículos
## Objetivo: Base de datos de vehículos mundial de referencia

---

## 📊 Auditoría Inicial (2026-07-11)

| Métrica | Actual | Objetivo |
|---|---|---|
| Marcas | 34 | 60+ |
| Modelos | 148 | 800+ |
| Generaciones | 162 | 1,500+ |
| Motores | 202 | 3,000+ |
| Brands con dimensions | 1 (Ford) | 60 |
| Brands con safety | 1 (Ford) | 60 |
| Brands con power_details | ~2 | 60 |
| Brands con emisiones/consumo | Todas | Todas |

### Diagnóstico por Marca

```
Muy completo (8+ modelos, specs):      Ford
Bueno (5-6 modelos, specs básicas):   Toyota, Chevrolet, Fiat, Hyundai, Jaguar, Kia, Land Rover, Lexus, Mazda, Mitsubishi, Nissan, Porsche, Renault, Subaru, Suzuki, Tesla
Medio (3-4 modelos):                  Alfa Romeo, Audi, BMW, Citroën, Chrysler, Dodge, DS, Honda, Lancia, Mercedes-Benz, Opel, Peugeot, Ram, Seat, Skoda, Volkswagen, Volvo
```

---

## 📋 Fase 1: APIs de Datos Técnicos (Prioridad Inmediata)

### APIs Recomendadas

| API | Free? | Datos | Precio | Prioridad |
|---|---|---|---|---|
| **Car2DB** (car2db.com) | ✅ Free test key (1000 req/mes) | 109K+ vehículos, 80+ specs técnicas | Desde $199/mes | ⭐ Alta |
| **Auto-Data.net** (api.auto-data.net) | ❌ Paga | 55K+ coches, 376+ marcas, specs detalladas | A medida | ⭐ Alta |
| **Auto.dev** (auto.dev) | ✅ Starter $0 (1000 llamadas/mes) | VIN, specs, equipamiento, precios | Desde $0/mes | ⭐ Alta |
| **NHTSA vPIC** (vpic.nhtsa.dot.gov) | ✅ 100% Gratis | Marcas, modelos, VIN decoding | Gratis | ✅ Usar ya |
| **CarAPI** (carapi.app) | ✅ Free dataset sin cuenta | Make/model/trim data | Desde $199/mes | Medio |
| **MarketCheck** (marketcheck.com) | ✅ 500 calls/mes gratis | Listings, specs, pricing | Desde $0/mes | Medio |
| **CarQueryAPI** | ✅ Gratis | Makes, models, trims | Gratis | ✅ Usar ya |
| **AutoHub** | ✅ Free tier | Especificaciones y valoración | Gratis | Medio |

### Acciones Inmediatas

1. **Obtener API key de Car2DB** (gratis, 1000 req/mes)
2. **Registrarse en Auto.dev** (tier gratis, 1000 llamadas/mes)
3. **Integrar NHTSA vPIC** para VIN decoding y validación
4. **Evaluar compra de Auto-Data.net** (mejor relación calidad/precio para specs técnicas)

---

## 🌍 Fase 2: Nuevas Marcas a Añadir (26 marcas)

### Alta Prioridad - Faltan en el dataset

| Marca | País | Modelos clave | Prioridad |
|---|---|---|---|
| **Mitsubishi** (mejorar) | Japón | Lancer Evo, Outlander, ASX | Alta |
| **Honda** (mejorar) | Japón | Civic, CR-V, HR-V, Accord | Alta |
| **Nissan** (mejorar) | Japón | GT-R, Qashqai, X-Trail, Leaf | Alta |
| **Mazda** (mejorar) | Japón | MX-5, CX-5, CX-30, 3 | Alta |
| **Hyundai** (mejorar) | Corea | Tucson, i30, Kona, Santa Fe | Alta |
| **Kia** (mejorar) | Corea | Sportage, Ceed, Sorento | Alta |
| **Volvo** (mejorar) | Suecia | XC60, XC90, S60, V60 | Alta |
| **Skoda** (mejorar) | Rep. Checa | Octavia, Superb, Kodiaq | Alta |
| **Seat** (mejorar) | España | León, Ibiza, Arona, Ateca | Alta |
| **Peugeot** (mejorar) | Francia | 208, 308, 3008, 5008 | Alta |
| **Citroën** (mejorar) | Francia | C3, C4, C5 Aircross | Alta |
| **Renault** (mejorar) | Francia | Clio, Mégane, Captur, Arkana | Alta |
| **Opel** (mejorar) | Alemania | Corsa, Astra, Mokka | Alta |
| **Fiat** (mejorar) | Italia | 500, Panda, Tipo, Ducato | Alta |

### Marcas Nuevas a Añadir

| Marca | País | Modelos clave |
|---|---|---|
| **Dacia** | Rumanía | Sandero, Duster, Jogger |
| **MG** | UK/China | MG4, ZS, HS |
| **Cupra** | España | Formentor, Leon, Born |
| **Polestar** | Suecia/China | 2, 3, 4, 5 |
| **BYD** | China | Atto 3, Seal, Dolphin, Han |
| **Rivian** | USA | R1T, R1S |
| **Lucid** | USA | Air, Gravity |
| **Fisker** | USA/Europe | Ocean, Pear |
| **Genesis** | Corea | G70, G80, GV70, GV80 |
| **Mini** | UK | Cooper, Countryman |
| **Smart** | Germany | #1, #3 |
| **Lancia** (mejorar) | Italia | Ypsilon, Delta |
| **Great Wall** | China | Ora, Wey, Haval |
| **XPeng** | China | G6, G9, P7 |
| **NIO** | China | ET5, ET7, ES6 |
| **SsangYong/KGM** | Corea | Tivoli, Korando, Rexton |
| **Maserati** | Italia | Grecale, MC20, Levante |
| **Ferrari** | Italia | SF90, Purosangue, 296 GTB |
| **Lamborghini** | Italia | Urus, Huracán, Revuelto |
| **Aston Martin** | UK | DBX, Vantage, DB12 |
| **McLaren** | UK | Artura, 750S, P1 |
| **Bentley** | UK | Bentayga, Continental GT |
| **Rolls-Royce** | UK | Spectre, Ghost, Cullinan |
| **Bugatti** | Francia | Mistral, Tourbillon |
| **Koenigsegg** | Suecia | Jesko, Regera, Gemera |
| **Pagani** | Italia | Huayra, Utopia |

### Total objetivo: 60+ marcas, 800+ modelos

---

## 🔧 Fase 3: Expandir Modelos por Marca (Objetivo 10-15 modelos/marca)

### Ejemplo: Honda (actual: 3 → objetivo: 12)

```
Actual: Civic, CR-V, Accord
Añadir: HR-V, Jazz/Fit, Insight, Pilot, Odyssey, Passport, Ridgeline, HR-V, NSX
```

### Ejemplo: BMW (actual: 3 → objetivo: 15)

```
Actual: Serie 3, X5, M3
Añadir: Serie 1, Serie 5, Serie 7, X1, X3, X6, Z4, i4, i7, iX, M5, M8
```

### Ejemplo: Toyota (actual: 6 → objetivo: 15)

```
Actual: Corolla, Camry, RAV4, Yaris, Hilux, Land Cruiser
Añadir: Prius, CH-R, Highlander, Sienna, Tacoma, Tundra, GR86, Supra, bZ4X
```

---

## 📐 Fase 4: Campos Técnicos Detallados por Generación

### Estructura Objetivo por Modelo

```json
{
  "name": "Modelo",
  "description": "...",
  "generations": [
    {
      "name": "Generación",
      "years": { "start": 2018, "end": null },
      "type_codes": ["XX"],
      "platforms": ["YY"],
      "body_styles": ["Hatchback", "Sedan", "Wagon"],
      "dimensions": {
        "length": 4374,
        "width": 1801,
        "height": 1459,
        "wheelbase": 2691,
        "ground_clearance": 139,
        "boot_capacity": 375,
        "fuel_tank": 55,
        "curb_weight": 1350,
        "gross_weight": 1850,
        "towing_capacity_braked": 1200,
        "towing_capacity_unbraked": 650
      },
      "engines": [
        {
          "displacement": "1.0",
          "fuel_type": "EcoBoost",
          "power_range": [100, 182],
          "torque": [170, 240],
          "compression_ratio": "10.5:1",
          "bore_stroke": "72.5 x 78.5",
          "valvetrain": "DOHC",
          "cylinders": 3,
          "valves_per_cylinder": 4,
          "fuel_system": "Direct Injection",
          "transmission": ["5MT", "6MT", "6AT"],
          "drive_type": ["fwd"],
          "emissions": [115, 165],
          "consumption": { "urban": [6.5], "extra_urban": [4.5], "combined": [5.5] },
          "eco_label": ["B", "C"],
          "euro_standard": "EURO 6"
        }
      ],
      "performance": {
        "0_100_kmh": [8.2, 11.5],
        "top_speed": [190, 260],
        "drag_coefficient": 0.28
      },
      "suspension": {
        "front": "McPherson Strut",
        "rear": "Multi-link"
      },
      "brakes": {
        "front": "Ventilated Discs",
        "rear": "Solid Discs",
        "abs": true,
        "esp": true,
        "ebd": true
      },
      "steering": {
        "type": "Electric Power Steering",
        "turning_circle": 10.8
      },
      "safety": {
        "airbags": 6,
        "abs": true,
        "esp": true,
        "ebd": true,
        "traction_control": true,
        "hill_descent": false,
        "lane_assist": true,
        "adaptive_cruise_control": true,
        "parking_sensors": true,
        "rear_camera": true,
        "blind_spot_monitoring": true,
        "cross_traffic_alert": true
      },
      "trims": ["Base", "S", "SE", "SEL", "ST", "RS", "Titanium"]
    }
  ]
}
```

### Campos Nuevos a Añadir a TODOS los modelos

| Categoría | Campos | Prioridad |
|---|---|---|
| **Dimensiones** | length, width, height, wheelbase, boot_capacity, fuel_tank | 🔴 Alta |
| **Performance** | 0_100_kmh, top_speed, drag_coefficient | 🔴 Alta |
| **Suspensión** | front, rear type | 🟡 Media |
| **Frenos** | front, rear type | 🟡 Media |
| **Seguridad** | airbags, lane_assist, ACC, parking_sensors | 🟡 Media |
| **Peso** | curb_weight, gross_weight | 🟢 Baja |
| **Compresión** | compression_ratio, bore_stroke | 🟢 Baja |
| **Dirección** | steering type, turning_circle | 🟢 Baja |

---

## 🔄 Fase 5: Automatización y Scripts

### Scripts a Crear

| Script | Propósito |
|---|---|
| `enhance_brand_models.cjs` | Añadir modelos faltantes a una marca |
| `add_technical_details.cjs` | Añadir dimensiones, performance, safety |
| `cross_check_apis.cjs` | Comparar dataset con NHTSA/Car2DB APIs |
| `validate_completeness.cjs` | Validar que todos los campos estén presentes |
| `generate_stats_report.cjs` | Generar reporte de cobertura |

### Pipeline de Enriquecimiento

```
1. NHTSA vPIC API → Obtener lista de modelos por marca → Añadir faltantes
2. Car2DB API → Obtener specs técnicas → Rellenar dimensiones/performance
3. Auto.dev API → Obtener safety/equipment → Rellenar ADAS
4. Cross-validation → Comparar fuentes y detectar inconsistencias
5. Human review → Validar datos críticos manualmente
```

---

## 📈 Fase 6: Roadmap y Priorización

### Semana 1-2: Fundación API
- [ ] Obtener API keys (Car2DB, Auto.dev, Auto-Data.net)
- [ ] Crear servicios PHP para integración con APIs
- [ ] Script `cross_check_apis.cjs` para validar modelos existentes
- [ ] Añadir 5 modelos por marca a las marcas con menos de 5

### Semana 3-4: Enriquecimiento Técnico
- [ ] Script `add_technical_details.cjs` para añadir dimensions/performance
- [ ] Actualizar 20 marcas con datos técnicos completos
- [ ] Integrar NHTSA vPIC para VIN decoding
- [ ] Validar datos con fuentes cruzadas

### Semana 5-6: Nuevas Marcas Premium
- [ ] Añadir Cupra, Dacia, MG, Polestar
- [ ] Añadir Genesis, Mini, Smart
- [ ] Añadir Maserati, Ferrari, Lamborghini
- [ ] Añadir Bentley, Rolls-Royce, Aston Martin

### Semana 7-8: Marcas Chinas y Eléctricas
- [ ] Añadir BYD, XPeng, NIO, Great Wall
- [ ] Añadir Rivian, Lucid, Fisker
- [ ] Añadir Bugatti, Koenigsegg, Pagani, McLaren

### Semana 9-10: Validación y Refinamiento
- [ ] Validación cruzada de todas las marcas
- [ ] Pruebas unitarias para datos críticos
- [ ] Reporte de cobertura final
- [ ] Documentación de API de datos

---

## 📊 KPIs de Progreso

| KPI | Inicio | Semana 2 | Semana 4 | Semana 6 | Semana 8 | Objetivo |
|---|---|---|---|---|---|---|
| Marcas | 34 | 34 | 40 | 50 | 60 | **60+** |
| Modelos | 148 | 200 | 350 | 550 | 800 | **800+** |
| Motores | 202 | 300 | 600 | 1200 | 2000 | **3000+** |
| Con dimensions | 1 | 10 | 30 | 45 | 60 | **60** |
| Con safety | 1 | 10 | 30 | 45 | 60 | **60** |
| Con performance | 0 | 5 | 20 | 40 | 60 | **60** |
| Tamaño dataset | 598 KB | 1 MB | 3 MB | 6 MB | 10 MB | **10 MB+** |

---

## 🛠️ Herramientas y Comandos

```bash
# Auditoría rápida
node scripts/audit_dataset.cjs

# Añadir modelos a una marca (futuro)
php artisan vehicles:enhance-brand Ford

# Validar dataset completo (futuro)
php artisan vehicles:validate --full

# Generar reporte de cobertura (futuro)
php artisan vehicles:report

# Backup del dataset
php artisan vehicles:backup-database

# Integrar datos desde API (futuro)
php artisan vehicles:import-from-api --source=car2db
```

---

## 💰 Presupuesto de APIs

| API | Costo/mes | Dato obtenido |
|---|---|---|
| Car2DB (test) | $0 | 1000 req/mes para test |
| Auto.dev (Starter) | $0 | 1000 llamadas/mes gratis |
| Auto-Data.net | A medida (~$50-200/mes) | 55K+ specs técnicas |
| NHTSA vPIC | $0 | Ilimitado |
| **Total** | **$0-200/mes** | |

---

## 🔍 Notas sobre APIs Específicas

### NHTSA vPIC API (GRATIS ✅)
- **Endpoints clave:** `/vehicles/GetAllMakes?format=json`, `/vehicles/GetModelsForMake/{make}?format=json`
- **Uso:** Validar modelos existentes, encontrar modelos faltantes
- **Ya integrada parcialmente**

### Car2DB API (TEST GRATIS ✅)
- **109K+ vehículos, 80+ specs técnicas**
- **API Key de prueba:** 1000 requests/mes gratis
- **Datos:** Engine specs, dimensions, performance, equipment, options

### Auto.dev API (STARTER GRATIS ✅)
- **1000 llamadas/mes gratis**
- **Datos:** VIN decoding, vehicle specifications, equipment, colors, MSRP
- **SDK para PHP disponible**

### Auto-Data.net API (PAGA)
- **55K+ coches, 376+ marcas**
- **Datos más detallados:** engine, transmission, dimensions, performance, fuel economy
- **Pago a medida:** solo por los parámetros que necesites
