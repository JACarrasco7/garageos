# Flujo Completo de Importación — GarageOS

> Visualización del proceso end-to-end desde solicitud hasta entrega

---

## 📊 Diagrama de Flujo

```mermaid
graph TD
    subgraph FASE_1["FASE 1: SOURCING (Antes del Wizard)"]
        A[Cliente solicita vehículo<br/>VehicleImportRequest] -->|Criterios: marca, modelo, presupuesto| B[Importadores ofertan<br/>VehicleImportOffer]
        B -->|Precio, plazo, garantía| C[Cliente acepta oferta]
        C -->|Firma de contrato<br/>ImportContract| D[Pago H1: Reserva 20%]
    end

    subgraph FASE_2["FASE 2: EJECUCIÓN (Wizard de 7 Pasos)"]
        D --> E[PASO 1: Verificación<br/>Importador encuentra coche<br/>Sube fotos/docs<br/>Genera informe certificado]
        E -->|Cliente aprueba informe| F[Pago H2: Compra 50%]
        F --> G[PASO 2: Compra<br/>Subir contrato alemán<br/>Verificar vendedor]
        G --> H[PASO 3: Transporte<br/>Placas temporales<br/>Tracking logístico]
        H --> I[PASO 4: ITV España<br/>Cita y aprobación]
        I --> J[PASO 5: Impuestos<br/>IEDMT + IVA/ITP]
        J --> K[PASO 6: DGT<br/>Matriculación]
        K --> L[PASO 7: Placas<br/>Montaje final]
        L -->|Cliente recibe coche| M[Pago H3: Entrega 30%]
    end

    subgraph RESULTADO["RESULTADO FINAL"]
        M --> N[Vehículo en<br/>'Mi Garaje']
    end

    style FASE_1 fill:#e3f2fd
    style FASE_2 fill:#fff3e0
    style RESULTADO fill:#e8f5e9
    style D fill:#ffcdd2
    style F fill:#ffcdd2
    style M fill:#ffcdd2
```

---

## 🎯 Momentos Críticos de Pago

| Hito | Cuándo | % Importe | Riesgo Cliente | Riesgo Importador |
|------|--------|-----------|----------------|-------------------|
| **H1: Reserva** | Al firmar contrato | 20% | ✅ Bajo (compromiso inicial) | ✅ Cubre gastos de búsqueda |
| **H2: Compra** | Tras verificación certificada | 50% | ⚠️ Medio (aprobó informe) | ✅ Pagó coche en DE |
| **H3: Entrega** | Al recibir vehículo | 30% | ✅ Nulo (lo tiene en mano) | ✅ Garantía de satisfacción |

---

## 🔍 Por qué este orden es importante

### ❌ Flujo INCORRECTO (Problema actual)
```
Cliente paga → Importador compra → Importador verifica
     ↓                ↓                    ↓
  Alto riesgo    Si el coche está mal    El cliente ya perdió el dinero
  financiero     pierde dinero           sin alternativa
```

### ✅ Flujo CORREGIDO (Lo que acabamos de implementar)
```
Cliente paga reserva → Importador verifica → Cliente aprueba → Pago compra
     ↓                      ↓                      ↓                  ↓
  Bajo riesgo          Informe detallado        Control total       Seguridad financiera
  (solo 20%)           (Carfax mejorado)        sobre la compra     para ambas partes
```

---

## 📝 Checklist por Fase

### Fase 1: Sourcing
- [ ] Cliente crea `VehicleImportRequest` con criterios
- [ ] Importador crea `VehicleImportOffer` con vehículo específico
- [ ] Cliente acepta oferta → Se crea `ImportContract`
- [ ] Cliente paga **H1 (20%)** via Stripe Connect

### Fase 2: Ejecución (Wizard)
1. **Verificación**
   - [ ] Importador encuentra vehículo según oferta
   - [ ] Sube fotos (exterior, interior, motor)
   - [ ] Sube documentos (COC, Ficha Técnica DE, ITV DE)
   - [ ] Sistema genera "Informe de Verificación"
   - [ ] Cliente revisa informe → Aprobado
   - [ ] Cliente paga **H2 (50%)**

2. **Compra**
   - [ ] Importador compra vehículo en Alemania
   - [ ] Sube contrato de compraventa (Kaufvertrag)
   - [ ] Verifica identidad del vendedor

3. **Transporte**
   - [ ] Gestiona placas temporales (Ausfuhrkennzeichen)
   - [ ] Añade eventos de tracking (recogida, en ruta, aduanas)
   - [ ] Sube foto del coche en cada evento

4. **ITV**
   - [ ] Programa cita ITV
   - [ ] Pasa ITV de importación
   - [ ] Obtiene ficha técnica española

5. **Impuestos**
   - [ ] Calcula IEDMT según CO₂
   - [ ] Liquida IVA o ITP
   - [ ] Paga IVTM (impuesto circulación)

6. **DGT**
   - [ ] Reúne toda la documentación
   - [ ] Matricula vehículo en España

7. **Placas**
   - [ ] Monta placas definitivas
   - [ ] Cliente confirma recepción
   - [ ] Cliente paga **H3 (30%)**

---

## 🔗 Documentos Relacionados

- [VEHICLE-IMPORT.md](./VEHICLE-IMPORT.md) — Documentación técnica del módulo
- [VEHICLE-IMPORT-PLAN.md](./VEHICLE-IMPORT-PLAN.md) — Plan de implementación de sourcing
- [VEHICLE-IMPORT-GUIDE.md](./VEHICLE-IMPORT-GUIDE.md) — Guía detallada del proceso legal DE→ES
