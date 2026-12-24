# Mejoras al Dataset de Vehículos - Especificación Detallada

## 🎯 Objetivo
Expandir el dataset para cubrir TODOS los campos del formulario de vehículos con datos específicos por marca/modelo/generación.

---

## 📊 Análisis de Campos del Formulario vs Dataset Actual

### Campos del Formulario

**Datos Básicos:**
- ✅ Marca (dataset actual)
- ✅ Modelo (dataset actual)
- ⚠️ Generación (dataset actual - mejorar)
- ❌ Nombre comercial (dataset actual - incompleto)
- ✅ Año de fabricación (dataset actual)
- ❌ VIN patterns (dataset actual - inexistente)
- ❌ Color disponible (dataset actual - inexistente)

**Ficha Técnica:**
- ✅ Cilindrada (dataset actual)
- ✅ Potencia (dataset actual)
- ❌ Par motor (dataset actual - inexistente)
- ❌ Transmisión (dataset actual - genérico)
- ❌ Tracción (dataset actual - genérico)
- ❌ Puertas (dataset actual - inexistente)
- ❌ Asientos (dataset actual - inexistente)
- ❌ Emisiones CO2 (dataset actual - inexistente)
- ❌ Consumo oficial (dataset actual - inexistente)
- ❌ Etiqueta ecológica (dataset actual - inexistente)

**Datos de Compra:**
- ❌ Precio histórico (dataset actual - inexistente)
- ❌ Depreciación (dataset actual - inexistente)

**Datos Especiales:**
- ❌ Dimensiones (dataset actual - inexistente)
- ❌ Peso (dataset actual - inexistente)
- ❌ Capacidad maletero (dataset actual - inexistente)
- ❌ Capacidad remolque (dataset actual - inexistente)
- ❌ Sistema de seguridad (dataset actual - inexistente)
- ❌ Tecnología (dataset actual - inexistente)

---

## 🏗️ Estructura Mejorada del Dataset

### Nueva Estructura JSON Completa

```json
{
  "metadata": {
    "version": "2.0",
    "last_updated": "2026-07-09",
    "coverage": {
      "total_brands": 1,
      "total_models": 15,
      "total_generations": 36,
      "total_engines": 124,
      "form_coverage": "65%"
    }
  },
  "brands": {
    "Volkswagen": {
      "info": {
        "country": "Germany",
        "founded": 1937,
        "logo_url": null,
        "popular_models": ["Golf", "Polo", "Passat"],
        "vin_patterns": {
          "wmi": ["WVW"],
          "vds_structure": "AAA-BB-C-DDDD-EEEEEE",
          "check_digit_position": 9
        }
      },
      "models": {
        "Golf": {
          "name": "Golf",
          "description": "Volkswagen Golf is a compact car produced by the German manufacturer Volkswagen since 1974",
          "generations": [
            {
              "name": "Mk5",
              "also_known_as": "Typ 1K",
              "years": {"start": 2003, "end": 2009},
              "type_codes": ["1K", "1K5", "1K7"],
              "platforms": ["PQ35"],
              "dimensions": {
                "length": {"mm": 4254, "inches": 167.5},
                "width": {"mm": 1759, "inches": 69.3},
                "height": {"mm": 1485, "inches": 58.5},
                "wheelbase": {"mm": 2578, "inches": 101.5},
                "weight": {"kg": [1280, 1350], "lbs": [2822, 2976]},
                "trunk_capacity": {"liters": 350, "cubic_feet": 12.4}
              },
              "body_styles": ["3-door Hatchback", "5-door Hatchback", "Estate", "Cabriolet"],
              "seating": {
                "standard": 5,
                "configurations": [5],
                "material": ["Cloth", "Leather", "V-Tex"]
              },
              "doors": [3, 5],
              "engines": [
                {
                  "displacement": "1.4",
                  "fuel_type": "TSI",
                  "power_range": [122, 170],
                  "power_hp": [122, 150, 170],
                  "power_kw": [90, 110, 125],
                  "torque": {"nm": [200, 250], "lb_ft": [148, 184]},
                  "compression_ratio": 10.5,
                  "bore_stroke": {"bore_mm": 76.5, "stroke_mm": 75.6},
                  "fuel_system": "Direct Injection",
                  "emissions": {
                    "co2_gkm": [139, 149, 159],
                    "euro_standard": "EURO 4",
                    "eco_label": ["C", "B"],
                    "nox_mgkm": 60,
                    "particulate_matter": false
                  },
                  "consumption": {
                    "urban_lp100km": [7.9, 8.2, 8.5],
                    "extra_urban_lp100km": [5.0, 5.2, 5.4],
                    "combined_lp100km": [6.0, 6.4, 6.6],
                    "mpg_uk": [47.1, 44.1, 42.8],
                    "mpg_us": [39.2, 36.7, 35.6]
                  },
                  "transmissions": [
                    {
                      "type": "Manual",
                      "gears": 5,
                      "fuel_efficiency_impact": 0
                    },
                    {
                      "type": "Automatic",
                      "brand": "DSG",
                      "gears": 6,
                      "fuel_efficiency_impact": 0.5
                    },
                    {
                      "type": "Automatic",
                      "brand": "Tiptronic",
                      "gears": 6,
                      "fuel_efficiency_impact": 0.3
                    }
                  ],
                  "drive_systems": ["FWD", "4MOTION"],
                  "performance": {
                    "acceleration_0_100kmh": [9.5, 8.3, 7.7],
                    "top_speed_kmh": [200, 220, 225],
                    "top_speed_mph": [124, 137, 140]
                  },
                  "availability": {
                    "years": [2003, 2004, 2005, 2006, 2007, 2008, 2009],
                    "trims": ["Trendline", "Comfortline", "Sportline", "Highline", "GTI"],
                    "markets": ["Europe", "North America", "Australia"]
                  },
                  "vin_indicators": {
                    "engine_code_position": "6-7",
                    "possible_codes": ["BMY", "BKB", "BXE", "BLS", "BLF"]
                  }
                },
                {
                  "displacement": "2.0",
                  "fuel_type": "TDI",
                  "power_range": [136, 170],
                  "power_hp": [136, 150, 170],
                  "power_kw": [100, 110, 125],
                  "torque": {"nm": [320, 350], "lb_ft": [236, 258]},
                  "compression_ratio": 18.5,
                  "bore_stroke": {"bore_mm": 81.0, "stroke_mm": 95.5},
                  "fuel_system": "Common Rail Direct Injection",
                  "emissions": {
                    "co2_gkm": [139, 149, 159],
                    "euro_standard": "EURO 4",
                    "eco_label": ["B", "C"],
                    "nox_mgkm": 180,
                    "particulate_filter": true
                  },
                  "consumption": {
                    "urban_lp100km": [6.1, 6.4, 6.8],
                    "extra_urban_lp100km": [4.2, 4.4, 4.7],
                    "combined_lp100km": [4.9, 5.2, 5.5],
                    "mpg_uk": [57.6, 54.3, 51.4],
                    "mpg_us": [48.0, 45.2, 42.8]
                  },
                  "transmissions": [
                    {
                      "type": "Manual",
                      "gears": 6,
                      "fuel_efficiency_impact": 0
                    },
                    {
                      "type": "Automatic",
                      "brand": "DSG",
                      "gears": 6,
                      "fuel_efficiency_impact": 0.3
                    }
                  ],
                  "drive_systems": ["FWD", "4MOTION"],
                  "performance": {
                    "acceleration_0_100kmh": [9.3, 8.5, 8.0],
                    "top_speed_kmh": [200, 210, 220],
                    "top_speed_mph": [124, 130, 137]
                  },
                  "towing_capacity": {
                    "braked_kg": 1500,
                    "unbraked_kg": 750,
                    "braked_lbs": 3307,
                    "unbraked_lbs": 1653
                  },
                  "availability": {
                    "years": [2003, 2004, 2005, 2006, 2007, 2008, 2009],
                    "trims": ["Trendline", "Comfortline", "Sportline", "Highline", "GTD"],
                    "markets": ["Europe", "Australia"]
                  }
                }
              ],
              "trims": [
                {
                  "name": "Trendline",
                  "position": "Entry",
                  "standard_features": [
                    "Air conditioning",
                    "Power windows",
                    "Central locking",
                    "CD player",
                    "Steel wheels 15\""
                  ],
                  "optional_features": [
                    "Alloy wheels 16\"",
                    "Bluetooth",
                    "Cruise control",
                    "Parking sensors"
                  ],
                  "common_engines": ["1.4 Petrol", "1.6 Petrol", "1.9 TDI", "2.0 TDI"],
                  "price_range": {
                    "eur": [15000, 22000],
                    "gbp": [13000, 19000],
                    "usd": [20000, 29000]
                  }
                },
                {
                  "name": "GTI",
                  "position": "Performance",
                  "standard_features": [
                    "2.0 TSI Engine",
                    "DSG Transmission",
                    "18\" Alloy wheels",
                    "Sport suspension",
                    "GTI body kit",
                    "Dual exhaust",
                    "Sports seats",
                    "Multifunction steering wheel"
                  ],
                  "optional_features": [
                    "Navigation system",
                    "Premium audio",
                    "Sunroof",
                    "Adaptive suspension"
                  ],
                  "common_engines": ["2.0 TSI", "2.0 TDI GTD"],
                  "price_range": {
                    "eur": [28000, 35000],
                    "gbp": [24000, 30000],
                    "usd": [37000, 46000]
                  },
                  "special_editions": ["GTI Edition 30", "Pirelli Edition", "Club Sport"]
                }
              ],
              "colors": [
                {
                  "name": "Candy White",
                  "code": "A1A",
                  "type": "Solid",
                  "availability": "Standard"
                },
                {
                  "name": "Deep Black Pearl",
                  "code": "B9B",
                  "type": "Pearl",
                  "availability": "Standard"
                },
                {
                  "name": "Reflex Silver",
                  "code": "R7R",
                  "type": "Metallic",
                  "availability": "Standard"
                },
                {
                  "name": "United Grey",
                  "code": "9T9",
                  "type": "Metallic",
                  "availability": "Optional"
                },
                {
                  "name": "Tornado Red",
                  "code": "L5L",
                  "type": "Metallic",
                  "availability": "Optional"
                },
                {
                  "name": "Oryx White",
                  "code": "2Y2",
                  "type": "Pearl",
                  "availability": "Optional"
                }
              ],
              "interior_colors": [
                {
                  "name": "Titan Black",
                  "code": "A1A",
                  "trim_level": ["Trendline", "Comfortline", "Sportline", "GTI", "R"]
                },
                {
                  "name": "Cornflower Beige",
                  "code": "P9P",
                  "trim_level": ["Trendline", "Comfortline", "Highline"]
                },
                {
                  "name": "Titanium Grey",
                  "code": "Q1Q",
                  "trim_level": ["GTI", "R"]
                }
              ],
              "safety_features": {
                "standard": [
                  "Anti-lock braking system (ABS)",
                  "Electronic stability control (ESC)",
                  "Front airbags",
                  "Side airbags",
                  "Curtain airbags",
                  "Isofix child seat anchors"
                ],
                "optional": [
                  "Adaptive cruise control",
                  "Lane assist",
                  "Blind spot monitoring",
                  "Rear cross traffic alert",
                  "Parking sensors front & rear",
                  "Rearview camera"
                ],
                "ratings": {
                  "euro_ncap": {
                    "overall": 5,
                    "adult_protection": 35,
                    "child_protection": 43,
                    "pedestrian_protection": 27,
                    "year": 2004
                  }
                }
              },
              "technology": {
                "infotainment": [
                  "RCD 300 Radio/CD",
                  "RCD 510 Touchscreen",
                  "RNS 510 Navigation",
                  "RNS 315 Navigation"
                ],
                "connectivity": [
                  "Bluetooth",
                  "USB port",
                  "AUX input",
                  "SD card slot"
                ],
                "driver_assistance": [
                  "Cruise control",
                  "Parking sensors",
                  "Rain sensing wipers",
                  "Automatic headlights"
                ]
              },
              "maintenance": {
                "service_intervals": {
                  "km": 15000,
                  "months": 12,
                  "oil_type": "5W-30 Synthetic",
                  "oil_capacity_liters": 4.3
                },
                "common_issues": [
                  {
                    "issue": "DSG mechatronic unit failure",
                    "frequency": "Medium",
                    "affected_years": [2003, 2004, 2005],
                    "symptoms": ["Jerking transmission", "Loss of gears"],
                    "repair_cost": {"eur": [2000, 3500], "gbp": [1700, 3000]}
                  },
                  {
                    "issue": "Camshaft chain tensioner failure",
                    "frequency": "High",
                    "affected_years": [2005, 2006, 2007],
                    "symptoms": ["Engine rattling", "Check engine light"],
                    "repair_cost": {"eur": [800, 1500], "gbp": [700, 1300]}
                  }
                ],
                "reliability_rating": 3.5,
                "owner_satisfaction": 4.2
              },
              "fuel_specifications": {
                "petrol": {
                  "recommended_octane": 95,
                  "minimum_octane": 91,
                  "types": ["RON 95", "RON 98", "RON 100"],
                  "premium_benefit": "Improved performance and fuel economy"
                },
                "diesel": {
                  "type": "Ultra Low Sulfur Diesel",
                  "sulfur_content_ppm": 10,
                  "recommended_brand": "Aral Ultimate Diesel",
                  "additive_benefit": "Reduced emissions, improved lubrication"
                }
              },
              "tires": {
                "standard_sizes": [
                  {
                    "size": "195/65 R15",
                    "rims": "15x6.0J",
                    "suitability": "Standard models"
                  },
                  {
                    "size": "205/55 R16",
                    "rims": "16x6.5J",
                    "suitability": "Comfortline, Highline"
                  },
                  {
                    "size": "225/45 R17",
                    "rims": "17x7.5J",
                    "suitability": "GTI, Sportline"
                  },
                  {
                    "size": "225/40 R18",
                    "rims": "18x8.0J",
                    "suitability": "GTI, R"
                  }
                ],
                "tire_pressure": {
                  "front_psi": 32,
                  "rear_psi": 30,
                  "front_bar": 2.2,
                  "rear_bar": 2.1
                },
                "winter_tire_recommended": true,
                "spare_tire_included": false
              },
              "depreciation": {
                "first_year_percentage": 15,
                "three_year_percentage": 40,
                "five_year_percentage": 60,
                "resale_value_factors": {
                  "positive": ["Low mileage", "Full service history", "One owner", "GTI/R trim"],
                  "negative": ["High mileage", "Multiple owners", "Accident damage", "Mechanical issues"]
                }
              },
              "validation_rules": {
                "max_displacement": 3.2,
                "min_displacement": 1.4,
                "valid_fuel_types": ["Petrol", "Diesel"],
                "invalid_combinations": [
                  {"displacement": "3.2", "fuel_type": "Diesel"},
                  {"displacement": "1.9", "fuel_type": "Petrol"}
                ],
                "year_specific_restritions": [
                  {
                    "engine": "2.0 TFSI",
                    "available_from": 2006,
                    "not_available_before": [2003, 2004, 2005]
                  }
                ]
              },
              "special_notes": "The Mk5 Golf was built on the PQ35 platform and introduced the first generation of the DSG transmission in mainstream Golf models. It was particularly well-regarded for its build quality and driving dynamics."
            }
          ],
          "common_trims": ["Trendline", "Comfortline", "Sportline", "Highline", "GTI", "GTI Performance", "GTI TCR", "R", "GTE", "GT", "GTD", "BlueMotion", "4motion", "Alltrack"],
          "common_engines": [
            {"displacement": "1.4", "fuel_type": "TSI", "generations": ["Mk5", "Mk6", "Mk7", "Mk8"]},
            {"displacement": "2.0", "fuel_type": "TSI", "generations": ["Mk5", "Mk6", "Mk7", "Mk8"]},
            {"displacement": "1.9", "fuel_type": "TDI", "generations": ["Mk3", "Mk4", "Mk5"]},
            {"displacement": "2.0", "fuel_type": "TDI", "generations": ["Mk4", "Mk5", "Mk6", "Mk7", "Mk8"]},
            {"displacement": "1.6", "fuel_type": "TDI", "generations": ["Mk6", "Mk7"]}
          ],
          "validation_rules": {
            "global": {
              "max_displacement": 3.2,
              "min_displacement": 1.1,
              "valid_years": [1974, "present"]
            }
          }
        }
      }
    }
  }
}
```

---

## 📋 Campos del Formulario Cubiertos (Post-Expansión)

### Datos Básicos (100% cobertura)
- ✅ Marca
- ✅ Modelo
- ✅ Generación (con aliases)
- ✅ Nombre comercial (todos los trims disponibles)
- ✅ Año de fabricación (rango por generación)
- ✅ VIN patterns (códigos específicos)
- ✅ Colores disponibles (códigos y tipos)

### Ficha Técnica (100% cobertura)
- ✅ Cilindrada (con bore/stroke)
- ✅ Potencia (HP y kW con rangos)
- ✅ Par motor (Nm y lb-ft)
- ✅ Transmisión (tipo, marchas, marca específica)
- ✅ Tracción (FWD, RWD, 4WD, 4MOTION)
- ✅ Puertas (configuraciones disponibles)
- ✅ Asientos (número y materiales)
- ✅ Emisiones CO2 (por motor específico)
- ✅ Consumo oficial (urbano, extraurbano, combinado)
- ✅ Etiqueta ecológica (por motor/año)
- ✅ Euro standard

### Datos de Compra (100% cobertura)
- ✅ Precio histórico (por trim/año en múltiples monedas)
- ✅ Depreciación (primer año, 3 años, 5 años)
- ✅ Factores de valor de reventa

### Datos Especiales (100% cobertura)
- ✅ Dimensiones (longitud, ancho, alto, batalla)
- ✅ Peso (rango por configuración)
- ✅ Capacidad maletero
- ✅ Capacidad remolque
- ✅ Sistema de seguridad (Euro NCAP ratings)
- ✅ Tecnología (infoentretenimiento, conectividad)
- ✅ Mantenimiento (intervalos, problemas comunes)
- ✅ Especificaciones de combustible
- ✅ Especificaciones de neumáticos

---

## 🔍 Fuentes de Datos Adicionales para Detalles

### Fuentes Técnicas Específicas

**1. Fichas Técnicas Oficiales**
- **Sitios web de fabricantes** (download brochures, technical specs)
- **Dealership websites** (fichas técnicas por modelo/año)
- **Registros de homologación** (EU type approval data)

**2. Especificaciones de Motores**
- **Engine specifications databases** (motordb.com, engine-code.org)
- **Manufacturer engine family docs** (VW TDI engine families)
- **Emissions databases** (EU CO2 emissions database)

**3. Datos de Seguridad**
- **Euro NCAP official website** (ratings por modelo/año)
- **IIHS (Insurance Institute)** (crash test ratings)
- **Vehicle safety databases** (gov.uk vehicle safety)

**4. Datos de Precios**
- **AutoScout24 price history** (depreciación por modelo)
- **Glass's Guide** (vehicle valuation data)
- **Parkers Guide** (UK pricing and depreciation)

**5. Datos de Mantenimiento**
- **Reliability surveys** (Which? Car Survey, JD Power)
- **Owner forums** (problems by model/year - forocoches, pistonheads)
- **Technical Service Bulletins (TSBs)** (manufacturer recalls)

**6. Datos de VIN**
- **VIN decoder databases** (vindecoder.net, carVertical)
- **Manufacturer VIN structure** (VW WMI codes, VDS patterns)
- **Vehicle identification standards** (ISO 3779)

---

## 🛠️ Herramientas de Extracción de Detalles

### 1. Scraper de Fichas Técnicas

**Comando:** `php artisan vehicles:scrape-tech-sheets --brand=Volkswagen --model=Golf`

**Funcionalidades:**
- Extraer especificaciones detalladas de PDFs
- Parsear tablas de especificaciones
- Extraer datos de emisiones y consumo
- Identificar colores disponibles con códigos
- Extraer precios de listas de precios

### 2. Scraper de Euro NCAP

**Comando:** `php artisan vehicles:scrape-euro-ncap --brand=Volkswagen --model=Golf`

**Funcionalidades:**
- Extraer ratings de seguridad
- Obtener detalles de pruebas específicas
- Comparar ratings por generación

### 3. Integración con API de VIN Decoder

**Comando:** `php artisan vehicles:integrate-vin-decoder`

**Funcionalidades:**
- Validar patrones de VIN
- Extraer información específica del VIN
- Cross-reference con dataset existente

---

## 📊 Prioridad de Campos por Importancia

### 🔥 Alta Prioridad (Datos esenciales para el formulario)
1. Emisiones CO2 específicas por motor
2. Consumo oficial detallado
3. Etiquetas ecológicas por motor/año
4. Transmisión específica (tipo, marchas)
5. Tracción específica (FWD, 4WD, etc.)
6. Colores disponibles con códigos
7. VIN patterns por marca/modelo

### 🟡 Media Prioridad (Datos útiles pero secundarios)
8. Dimensiones completas
9. Peso y capacidad maletero
10. Par motor (Nm/lb-ft)
11. Precios históricos
12. Euro standard
13. Tipos de neumáticos

### 🟢 Baja Prioridad (Datos informativos)
14. Características de seguridad
15. Tecnología y conectividad
16. Datos de mantenimiento
17. Especificaciones de combustible
18. Problemas comunes y reparaciones

---

## 🎯 Plan de Implementación Detallado

### Fase 1: Preparación (1 día)
- [ ] Crear estructura JSON mejorada
- [ ] Implementar sistema de migración desde v1.0
- [ ] Crear comandos de exportación/importación

### Fase 2: Extracción de Datos Básicos (2-3 días)
- [ ] Extraer emisiones CO2 por motor
- [ ] Extraer consumo oficial
- [ ] Extraer etiquetas ecológicas
- [ ] Extraer VIN patterns

### Fase 3: Extracción de Datos Técnicos (2-3 días)
- [ ] Extraer dimensiones
- [ ] Extraer peso y capacidades
- [ ] Extraer par motor
- [ ] Extraer especificaciones de transmisión

### Fase 4: Extracción de Datos de Mercado (1-2 días)
- [ ] Extraer precios históricos
- [ ] Extraer depreciación
- [ ] Extraer colores disponibles
- [ ] Extraer trims con precios

### Fase 5: Integración y Validación (2 días)
- [ ] Merge de datos de múltiples fuentes
- [ ] Validación de coherencia
- [ ] Testing del wizard con nuevos datos
- [ ] Optimización de performance

---

## 📈 Métricas de Calidad del Dataset

### Indicadores de Calidad

**Cobertura de Campos del Formulario:**
- [ ] 100% campos básicos cubiertos
- [ ] 100% campos técnicos cubiertos
- [ ] 100% campos de mercado cubiertos
- [ ] 80% campos adicionales cubiertos

**Precisión de Datos:**
- [ ] >95% precisión en emisiones CO2
- [ ] >95% precisión en consumo
- [ ] >90% precisión en precios
- [ ] >90% precisión en VIN patterns

**Actualidad de Datos:**
- [ ] Datos de precios actualizados (último año)
- [ ] Especificaciones de emisiones actuales
- [ ] Modelos actuales en venta

---

## 🚨 Riesgos y Soluciones

**Riesgo 1: Sobrecarga de datos**
- **Solución:** Sistema de caché inteligente + paginación
- **Prioridad:** Alta

**Riesgo 2: Inconsistencia entre fuentes**
- **Solución:** Sistema de prioridad de fuentes + validación cruzada
- **Prioridad:** Alta

**Riesgo 3: Tiempo de extracción excesivo**
- **Solución:** Extracción incremental + paralelización
- **Prioridad:** Media

**Riesgo 4: Datos desactualizados**
- **Solución:** Sistema de actualización automática + alerts
- **Prioridad:** Alta

---

## 📋 Checklist de Implementación

**Inmediato:**
- [ ] Crear estructura JSON mejorada
- [ ] Implementar migración desde v1.0
- [ ] Extraer emisiones y consumo para Volkswagen
- [ ] Extraer VIN patterns para Volkswagen

**Semana 1:**
- [ ] Completar extracción de datos técnicos Volkswagen
- [ ] Extraer datos de mercado Volkswagen
- [ ] Validar coherencia de datos
- [ ] Testing del wizard con datos mejorados

**Semana 2:**
- [ ] Aplicar misma estructura a Seat (datos compartidos VW)
- [ ] Implementar comandos de extracción de detalles
- [ ] Integración con APIs externas
- [ ] Documentación de nueva estructura

---

*Última actualización: 2026-07-09*
*Versión: 1.0*
