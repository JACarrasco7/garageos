# Análisis Crítico del Wizard de Importación

> Revisión de pasos, lógica, orden y organización de datos

---

## 🔍 Estado Actual: Problemas Identificados

### Problema 1: **Falta el paso "Verification"**

**Situación:**
- El wizard tiene 7 pasos definidos en `Wizard.vue`: `verification, purchase, transport, itv_inspection, taxes, dgt_registration, plates`
- Solo existen 6 archivos de pasos: `Purchase, Transport, ItvInspection, Taxes, DgtRegistration, Plates`
- El paso `verification` no tiene componente

**Impacto:** El flujo de pago H2 (50%) no tiene un trigger claro. Según la documentación:
> "Evento: `verification_status = 'CERTIFIED'` → Pago H2 (50%)"

Sin este paso, no se puede implementar el flujo de pagos por hitos correctamente.

---

### Problema 2: **"Purchase" contiene datos de "Verification"**

**Situación actual en `Purchase.vue`:**
```typescript
const form = useForm({
  seller_name: '',
  seller_contact: '',
  vehicle_price: '',           // ✅ OK: Pago al vendedor
  currency: 'EUR',
  purchase_country: 'DE',
  purchase_date: '',           // ✅ OK: Fecha de transacción
  vin: '',                     // ❌ INCORRECTO: Esto es del paso Verification
  brand: '',                   // ❌ INCORRECTO: Esto es del paso Verification
  model: '',                   // ❌ INCORRECTO: Esto es del paso Verification
  year: '',                    // ❌ INCORRECTO: Esto es del paso Verification
  engine_cc: '',               // ❌ INCORRECTO: Esto es del paso Verification
  power_kw: '',                // ❌ INCORRECTO: Esto es del paso Verification
  co2_emissions: '',           // ❌ INCORRECTO: Esto es del paso Verification
  invoice_file: null,          // ✅ OK: Comprobante del pago
  coc_file: null,              // ❌ INCORRECTO: Esto es del paso Verification
  technical_data_file: null,   // ❌ INCORRECTO: Esto es del paso Verification
  original_itv_file: null,     // ❌ INCORRECTO: Esto es del paso Verification
})
```

**¿Por qué es incorrecto?**
- En el paso "Purchase" el coche **YA ESTÁ VERIFICADO Y APROBADO** por el cliente
- El VIN, marca, modelo, etc. se definen cuando el importador encuentra el vehículo (paso 1)
- Preguntar estos datos en el paso 2 es redundante y propenso a errores

---

### Problema 3: **Orden lógico vs. Realidad legal**

**Orden actual:**
1. Verification ← NUEVO
2. Purchase (contiene datos del vehículo) ← PROBLEMA
3. Transport
4. ITV
5. Taxes
6. DGT
7. Plates

**Orden real según trámite legal:**
```
[Encontrar coche] → [Verificar/Inspeccionar] → [Comprar] → [Exportar] → [Transportar]
     ↓                    ↓                       ↓           ↓            ↓
   Paso 1              Paso 1 (parte)           Paso 2      Paso 2      Paso 3
  Verification      Verification (en DE)      Purchase   Placas TP   Transport
                                                                              ↓
                                                                           Paso 4
                                                                             ITV
                                                                              ↓
                                                                           Paso 5
                                                                         Impuestos
                                                                              ↓
                                                                           Paso 6
                                                                             DGT
                                                                              ↓
                                                                           Paso 7
                                                                          Placas ES
```

**Problema:** "Exportar" y "Placas temporales" están mezclados en pasos diferentes.

---

## 📋 Propuesta de Reestructuración

### Nueva Estructura de 7 Pasos

| # | Paso | Datos Principal | Evento Clave | Pago Asociado |
|---|------|-----------------|--------------|---------------|
| 1 | **Discovery** | VIN, ubicación, fotos DE, link anunciado, precio DE | Importador encuentra coche | Ninguno |
| 2 | **Verification** | Documentos (COC, Ficha DE, ITV DE), fotos completas, informe certificado | `verification_status = 'CERTIFIED'` | **H2 (50%)** |
| 3 | **Purchase** | Contrato Kaufvertrag, precio pagado, fecha compra, vendedor confirmado | `purchase_status = 'PAID'` | Ninguno (dinero ya viajó) |
| 4 | **Export & Transport** | Placas temporales, seguro export, tracking, fotos transporte | Llegada a España | Ninguno |
| 5 | **ITV & Homologation** | Cita ITV, ficha técnica ES, certificado ITV | `itv_status = 'PASSED'` | Ninguno |
| 6 | **Taxes & DGT** | IEDMT, IVA/ITP, permiso circulación, tarjeta ITV | `dgt_status = 'REGISTERED'` | Ninguno |
| 7 | **Delivery** | Placas ES montadas, foto final, entrega confirmada | `delivery_status = 'CONFIRMED'` | **H3 (30%)** |

---

## 🎯 Lógica de Cada Paso (Propuesto)

### Paso 1: Discovery (El importador encuentra el coche)

**Responsable:** Importador
**Quién ve:** Importador (privado), Cliente (solo básico)

**Datos:**
```typescript
{
  vin: string,                    // Obligatorio, 17 caracteres
  source_link: string,            // URL del anuncio (Mobile.de, AutoScout24, etc.)
  source_country: 'DE',           // País de origen
  city: string,                   // Ciudad donde está el coche
  distance_km: number,            // Distancia al importador (para cálculo coste transporte)
  initial_price_eur: number,      // Precio del anuncio (sin impuestos ES)
  photos_exterior: File[],        // 4-6 fotos: frontal, lateral, trasera, interior, motor
  seller_type: 'dealer' | 'private', // Tipo de vendedor
  notes: string                   // Observaciones del importador
}
```

**Lógica:**
- El importador busca coches según los criterios de la oferta aceptada
- Sube fotos y el link del anuncio
- El cliente solo ve "Coche encontrado" con fotos básicas, sin acceder al link (para que no se salte)
- Si el cliente no le gusta, puede pedir que se busque otro (coste extra según contrato)

**Validación:**
- VIN debe tener 17 caracteres
- Mínimo 4 fotos
- Precio debe estar en rango de la oferta (+/- 10%)

---

### Paso 2: Verification (Informe certificado del vehículo)

**Responsable:** Importador + Sistema
**Quién ve:** Cliente (todos los datos)

**Datos:**
```typescript
{
  vin: string,                    // (heredado de Discovery)
  brand: string,                  // (autocompletado del VIN)
  model: string,                  // (autocompletado del VIN)
  year: number,                   // (autocompletado del VIN)
  engine_cc: number,              // (autocompletado del VIN)
  power_kw: number,               // (autocompletado del VIN)
  co2_emissions: number,          // (autocompletado del VIN)
  fuel_type: string,              // (autocompletado del VIN)
  transmission: string,           // (autocompletado del VIN)
  odometer_km: number,            // Kilometraje real (manual)
  has_coc: boolean,               // Tiene Certificado de Conformidad
  coc_file: File,                 // Subida del CoC
  technical_data_file: File,      // Ficha técnica alemana
  original_itv_file: File,        // ITV original (TÜV, DEKRA)
  photos_detailed: File[],        // Fotos detalladas: motor, chasis, neumáticos, etc.
  inspection_date: string,        // Fecha de inspección del importador
  inspection_notes: string,       // Notas de la inspección física
  verification_status: 'PENDING' | 'APPROVED' | 'REJECTED' | 'CERTIFIED'
}
```

**Lógica:**
1. El importador sube los documentos oficiales
2. El sistema intenta decodificar el VIN (API NHTSA u otras)
3. El importador añade fotos detalladas y notas de inspección
4. El sistema genera el "Informe de Verificación":
   - Datos técnicos
   - Estado general (golpes, óxido, mecánica)
   - Historial (consultas a bases de datos)
   - Validez de documentos
   - Recomendaciones
5. El cliente revisa el informe y aprueba o rechaza
6. Si aprueba → `verification_status = 'CERTIFIED'` → Dispara pago H2

**Validación:**
- VIN debe coincidir con el paso Discovery
- Documentos obligatorios: CoC, Ficha técnica DE, ITV DE
- Datos técnicos deben ser consistentes entre documentos
- Si no hay CoC → Marca "homologación requerida" (alerta para paso ITV)

---

### Paso 3: Purchase (Confirmación de compra en Alemania)

**Responsable:** Importador
**Quién ve:** Cliente (resumen)

**Datos:**
```typescript
{
  vin: string,                    // (heredado, read-only)
  purchase_price_eur: number,     // Precio pagado al vendedor (puede diferir del inicial)
  purchase_date: string,          // Fecha de compra
  seller_name: string,            // Nombre del vendedor
  seller_type: 'dealer' | 'private',
  seller_verified: boolean,       // Se verificó identidad del vendedor
  contract_file: File,            // Kaufvertrag firmado
  invoice_file: File,             // Factura de compra (Rechnung)
  payment_method: 'transfer' | 'cash' | 'financed',
  purchase_notes: string,
  purchase_status: 'PENDING' | 'PAID'
}
```

**Lógica:**
1. El importador paga al vendedor en Alemania (el dinero viene de H2)
2. Sube el contrato de compraventa (Kaufvertrag)
3. Sube la factura (Rechnung)
4. Marca la compra como completada
5. El sistema valida que el VIN coincida con pasos anteriores
6. El cliente ve "Comprado en Alemania el [fecha]" con resumen

**Validación:**
- VIN debe coincidir con paso Verification
- Precio de compra debe ser razonable vs. oferta (+/- 15%)
- Contrato debe estar firmado por ambas partes
- Factura debe tener fecha y importe

---

### Paso 4: Export & Transport (Llevar el coche a España)

**Responsable:** Importador
**Quién ve:** Cliente (tracking en tiempo real)

**Datos:**
```typescript
{
  export_license_plate: string,       // Placas temporales (Ausfuhrkennzeichen)
  export_license_valid_until: string, // Fecha caducidad placas
  export_insurance_file: File,        // Seguro export
  transport_type: 'temp_plates' | 'flatbed' | 'trailer',
  transport_provider: string,         // Empresa de transporte
  transport_cost_eur: number,         // Coste del transporte
  tracking_number: string,            // Número de seguimiento
  estimated_arrival: string,          // Fecha estimada llegada
  events: TransportEvent[]            // Array de eventos de tracking
}

// TransportEvent interface:
interface TransportEvent {
  status: 'pickup_scheduled' | 'picked_up' | 'in_transit' | 'customs' | 'delivered',
  location: string,                   // "Múnich, DE" o coordenadas
  photo?: File,                       // Foto del evento
  notes?: string,
  occurred_at: string                 // Timestamp
}
```

**Lógica:**
1. El importador gestiona las placas temporales en Alemania
2. Sube el seguro de export
3. Contrata transporte o conduce él mismo
4. Añade eventos de tracking:
   - Recogida del coche (con foto)
   - En ruta (opcional, cada día)
   - En aduanas (si aplica)
   - Entregado en España (con foto)
5. El cliente ve una línea de tiempo de eventos
6. Sistema envía notificaciones automáticas
7. Alerta de ITV deadline: 30 días desde llegada

**Validación:**
- Placas temporales deben ser válidas (> fecha actual)
- Seguro debe cubrir periodo de transporte
- Mínimo 2 eventos: "recogida" y "entrega"

---

### Paso 5: ITV & Homologation (Inspección en España)

**Responsable:** Importador
**Quién ve:** Cliente (resumen)

**Datos:**
```typescript
{
  has_coc: boolean,                   // (heredado de Verification)
  homologation_required: boolean,     // Calculado: !has_coc
  homologation_provider: string,      // Empresa de homologación (si aplica)
  homologation_cost_eur: number,      // Coste homologación (si aplica)
  homologation_file: File,            // Certificado homologación (si aplica)
  itv_station: string,                // Estación ITV
  itv_appointment_date: string,       // Fecha cita
  itv_result: 'passed' | 'passed_repairs' | 'failed',
  itv_certificate_file: File,         // Ficha técnica española
  itv_defects: string,                // Defectos encontrados (si aplica)
  itv_repair_deadline: string,        // Plazo para reparaciones (si aplica)
  itv_notes: string
}
```

**Lógica:**
1. Si tiene CoC → Cita ITV directa
2. Si no tiene CoC → Homologación previa obligatoria
3. El importador programa cita ITV
4. Pasa ITV y obtiene ficha técnica española
5. Sube el certificado ITV y ficha técnica ES
6. El cliente ve "ITV aprobada" con fecha y datos
7. Si hay reparaciones → Marca estado y plazo

**Validación:**
- ITV no puede pasar antes de llegada a España
- Ficha técnica ES debe tener el mismo VIN que pasos anteriores
- Si no hay CoC, debe haber certificado de homologación

---

### Paso 6: Taxes & DGT (Impuestos y matriculación)

**Responsable:** Importador (+ Gestoría si usa)
**Quién ve:** Cliente (resumen)

**Datos:**
```typescript
{
  co2_emissions: number,             // (heredado de Verification)
  iedmt_band: number,                 // Tramo IEDMT (0, 4.75, 11.25, 16.00)
  iedmt_amount_eur: number,           // Calculado según tramo
  iedmt_paid: boolean,
  iedmt_file: File,                   // Justificante IEDMT
  tax_type: 'vat' | 'itp',            // IVA (nuevo) o ITP (segunda mano)
  tax_amount_eur: number,             // IVA/ITP calculado
  tax_paid: boolean,
  tax_file: File,                     // Justificante IVA/ITP
  ivtm_amount_eur: number,            // Impuesto circulación (IVTM)
  ivtm_paid: boolean,
  ivtm_file: File,                    // Justificante IVTM
  dgt_submission_type: 'online' | 'gestoria',
  dgt_provider: string,               // Gestoría (si aplica)
  dgt_file_number: string,            // Nº expediente DGT
  dgt_submission_date: string,        // Fecha presentación
  dgt_submission_file: File,          // Justificante presentación
  permit_circulation_file: File,      // Permiso de circulación
  vehicle_card_file: File,            // Tarjeta ITV española
  insurance_policy_file: File,        // Póliza seguro español
  dgt_notes: string
}
```

**Lógica:**
1. Sistema calcula IEDMT automáticamente según CO2
2. Sistema calcula IVA (19% precio + IEDMT) o ITP (según CCAA)
3. Importador paga impuestos (el dinero viene de H2 + H3)
4. Sube justificantes de pago
5. Presenta matriculación en DGT (online o gestoría)
6. Obtiene permiso de circulación y tarjeta ITV
7. Sube póliza de seguro español
8. El cliente ve "Matriculado el [fecha]" con placa asignada

**Validación:**
- ITV debe estar aprobada antes de DGT
- Todos los impuestos deben estar pagados
- Documentos DGT deben tener fecha reciente

---

### Paso 7: Delivery (Entrega del coche)

**Responsable:** Importador + Cliente
**Quién ve:** Cliente (todos los datos)

**Datos:**
```typescript
{
  plate_spanish: string,              // Matrícula definitiva
  plates_provider: string,            // Proveedor de placas
  plates_cost_eur: number,
  plates_installation_date: string,
  plates_photo_file: File,            // Foto del coche con placas ES
  delivery_date: string,              // Fecha de entrega
  delivery_location: string,          // Dónde se entrega
  odometer_km_final: number,          // Kilometraje final
  fuel_level: string,                 // Nivel combustible
  delivery_photo_file: File,          // Foto de entrega con cliente
  client_signed: boolean,             // Cliente firmó recibo
  client_notes: string,               // Notas del cliente
  importer_notes: string,
  delivery_status: 'PENDING' | 'CONFIRMED' | 'DISPUTED'
}
```

**Lógica:**
1. El importador monta las placas definitivas
2. Sube foto del coche con placas ES
3. Se reúne con el cliente para la entrega
4. El cliente verifica que el coche coincide con el informe de verificación
5. El cliente firma el recibo de entrega
6. El sistema marca `delivery_status = 'CONFIRMED'`
7. Dispara el pago H3 (30%) al importador
8. El vehículo se crea en "Mi Garaje" del cliente

**Validación:**
- DGT debe estar completada antes de delivery
- Foto de placas debe ser clara y legible
- Cliente debe firmar confirmación
- Si hay discrepancia → `delivery_status = 'DISPUTED'` → Mediación

---

## ❓ Preguntas y Decisiones Pendientes

### 1. ¿Deberíamos unir "Taxes" y "DGT"?

**Argumentos a favor:**
- En la práctica se hacen casi simultáneamente (pagan impuestos → matriculan)
- El usuario espera "Impuestos y matriculación" como un solo trámite
- Menos clics, mejor UX

**Argumentos en contra:**
- A veces hay espera entre pagar impuestos y recibir respuesta DGT
- Diferente responsable: Hacienda vs DGT
- Mejor tracking del estado

**Recomendación:** Mantener separados pero mostrar como "Paso 5: Impuestos y DGT" en UI con sub-estados.

---

### 2. ¿El paso "Discovery" debería ser parte del wizard?

**Opción A:** Sí, es el paso 1
- ✅ Flujo claro y secuencial
- ✅ El cliente puede rechazar el coche encontrado
- ❌ Riesgo de que el cliente contacte al vendedor directamente

**Opción B:** No, es "pre-wizard"
- ✅ El cliente no ve hasta que el importador tiene algo sólido
- ✅ Menor riesgo de bypass
- ❌ Menor transparencia para el cliente

**Recomendación:** Opción A con medidas de seguridad:
- No mostrar el link del anuncio al cliente
- Solo mostrar fotos básicas hasta Verification
- Opción "No me gusta, busca otro" (coste extra según contrato)

---

### 3. ¿Qué pasa si el cliente rechaza el paso "Verification"?

**Opción A:** Se devuelve el 50% de H2
- ✅ Protege al cliente
- ❌ El importador pierde tiempo y dinero

**Opción B:** Se deduce un porcentaje de gestión
- ✅ Más justo con el importador
- ❌ Puede crear conflictos

**Opción C:** Se intenta corregir (segunda oportunidad)
- ✅ Flexibilidad
- ❌ Prolonga el proceso

**Recomendación:** Opción B (deducción 10-20% según contrato).

---

## 🎨 Mejoras UX Sugeridas

### 1. Barra de progreso con hitos de pago

```
[████████░░░░░░░░░] 60% - Paso 4/7

H1 ✓ (20% pagado)  |  H2 ✓ (50% pagado)  |  H3 ○ (30% pendiente)
```

### 2. Timeline de eventos en vivo

```mermaid
graph LR
    A[✓ Verification] --> B[✓ Purchase]
    B --> C[✓ Pickup DE]
    C --> D[→ En ruta]
    D --> E[○ ITV España]
    E --> F[○ Impuestos]
    F --> G[○ DGT]
    G --> H[○ Entrega]
```

### 3. Notificaciones push en cada evento

- "El importador ha encontrado un coche: BMW 320d 2019"
- "Informe de verificación listo para revisar"
- "Coche aprobado → Pago 50% procesado"
- "El coche ha llegado a España"
- "ITV aprobada → Pendiente impuestos"
- "Matriculación completada: 1234-BBB"
- "Coche disponible para entrega"

### 4. Botón "Ver documento" en cada paso

Mostrar thumbnails de los documentos subidos con lightbox para inspección.

---

## 📊 Resumen de Cambios Propuestos

| Cambio | Estado | Prioridad |
|--------|--------|-----------|
| Crear componente `Discovery.vue` | Pendiente | Alta |
| Crear componente `Verification.vue` | Pendiente | Alta |
| Refactorizar `Purchase.vue` (solo datos de transacción) | Pendiente | Alta |
| Unificar `Export & Transport` en un solo paso | Pendiente | Media |
| Mantener `Taxes` y `DGT` separados pero agrupar en UI | Pendiente | Baja |
| Mantener `Delivery` como paso final | Pendiente | Alta |
| Implementar pagos por hitos | Pendiente | Alta |

---

## 🚀 Próximos Pasos

1. **Crear `Discovery.vue`**: Formulario básico para importador encuentre coche
2. **Crear `Verification.vue`**: Subida de documentos + generación de informe certificado
3. **Refactorizar `Purchase.vue`**: Eliminar datos de vehículo, solo transacción
4. **Actualizar `Wizard.vue`**: Orden correcto de pasos
5. **Actualizar backend**: Modelo `VehicleImport` con campos nuevos
6. **Implementar pagos**: Integrar con hitos H1, H2, H3
7. **Testing**: Flujo completo con roles de cliente e importador
