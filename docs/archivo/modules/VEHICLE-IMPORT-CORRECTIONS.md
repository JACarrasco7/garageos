# Corrección del Wizard de Importación

> Reestructuración completa del flujo según guía oficial DE→ES

---

## ❌ Problema Detectado

El wizard previo de 8 pasos mezclaba incorrectamente dos fases distintas:

1. **FASE 1: Sourcing** (búsqueda y verificación del vehículo)
2. **FASE 2: Ejecución** (compra, transporte, ITV, impuestos, DGT, placas)

Esto creaba confusión porque el cliente debía aprobar el vehículo dentro del wizard, cuando esto debería ocurrir **antes** de iniciar el trámite de importación.

---

## ✅ Solución Implementada

### Separación Clara de Fases

#### FASE 1: Sourcing (Fuera del Wizard)
```
Cliente solicita → Importador oferta → Contrato → Pago H1 (20%)
→ Importador encuentra coche → Importador verifica coche
→ Cliente revisa informe → Cliente aprueba → Pago H2 (50%)
```

**Componente:** `VehicleVerificationInfo.vue`
- Búsqueda del vehículo (VIN, link, fotos, precio)
- Verificación de documentos (COC, Ficha DE, ITV DE)
- Generación de informe certificado
- Cliente aprueba o rechaza

#### FASE 2: Ejecución (Wizard de 6 Pasos)
```
Compra → Transporte → ITV → Impuestos → DGT → Placas → Pago H3 (30%)
```

**Wizard:** `Import/Wizard.vue` con 6 pasos según guía oficial:

1. **Purchase** - Compra en Alemania
   - Contrato de compraventa (Kaufvertrag)
   - Factura oficial (Rechnung)
   - Datos del vendedor y transacción

2. **Transport** - Transporte a España
   - Placas temporales (Ausfuhrkennzeichen)
   - Tracking logístico
   - Fecha de llegada

3. **ITV** - ITV de importación
   - Cita ITV
   - Ficha técnica española
   - Homologación si no hay CoC

4. **Taxes** - Liquidación de impuestos
   - IEDMT (según CO₂)
   - IVA o ITP
   - IVTM

5. **DGT** - Matriculación DGT
   - Documentación completa
   - Permiso de circulación
   - Tarjeta ITV

6. **Plates** - Placas físicas
   - Montaje placas definitivas
   - Entrega confirmada
   - **Evento:** Pago H3 (30%)

---

## 📋 Archivos Modificados

### Actualizados
- `Import/Wizard.vue` - Simplificado de 8 a 6 pasos
- `Import/WizardSteps/Purchase.vue` - Refactorizado (solo datos de transacción)

### Creados
- `Components/VehicleVerificationInfo.vue` - Componente de verificación (FASE 1)

### Eliminados (no necesarios)
- `Import/WizardSteps/Discovery.vue` - Movido a FASE 1
- `Import/WizardSteps/Verification.vue` - Movido a FASE 1

---

## 🎯 Pagos por Hitos (Corregidos)

| Hito | Cuándo | Porcentaje | Ubicación |
|------|--------|------------|-----------|
| **H1: Reserva** | Al firmar contrato | 20% | FASE 1 (Sourcing) |
| **H2: Verificación** | Al certificar vehículo | 50% | FASE 1 (Sourcing) |
| **H3: Entrega** | Al confirmar entrega | 30% | FASE 2 (Wizard - Paso 6) |

---

## 🚨 Cambios Clave

1. **El wizard ahora inicia cuando el vehículo YA ESTÁ VERIFICADO Y APROBADO**
2. **No hay más pasos de búsqueda/verificación dentro del wizard**
3. **El flujo es más simple y directo (6 pasos reales)**
4. **Los hitos de pago H1 y H2 ocurren ANTES del wizard**
5. **Solo H3 (30%) se paga al finalizar el wizard**

---

## 📊 Flujo Visual Corregido

```
┌─────────────────────────────────────────────────────────┐
│ FASE 1: SOURCING (antes del wizard)                       │
└─────────────────────────────────────────────────────────┘
  Solicitud → Oferta → Contrato → Verificación → Aprobación
       ↓          ↓         ↓            ↓             ↓
     H1 (20%)   Importador  Pago H1     Informe      Pago H2
              ofrece       firmado     certificado    (50%)

                      ↓
┌─────────────────────────────────────────────────────────┐
│ FASE 2: EJECUCIÓN (wizard de 6 pasos)                   │
└─────────────────────────────────────────────────────────┘
  1. Compra → 2. Transporte → 3. ITV → 4. Impuestos → 5. DGT → 6. Placas
       ↓          ↓              ↓          ↓          ↓          ↓
      Compra    Placas         ITV      IEDMT/ITP  Matriculación    Pago H3
      en DE     temporales     España                                 (30%)
```

---

## ✨ Mejoras de Diseño

- Banner de hitos de pago actualizado (H1 ✓, H2 ✓, H3 ○/✓)
- Badges de pasos simplificados (6 en lugar de 8)
- Progreso más claro y directo
- Menor fricción para el usuario

---

## 🎓 Referencia Oficial

Según la guía oficial [VEHICLE-IMPORT-GUIDE.md](./VEHICLE-IMPORT-GUIDE.md), el flujo de ejecución son 6 pasos:
1. Compra en Alemania
2. Transporte a España
3. ITV de importación
4. Liquidación de impuestos
5. Matriculación DGT
6. Placas físicas

El wizard ahora refleja exactamente este flujo.
