# Workflow Importación Vehículos v2.0

> Rediseño del flujo de importación basado en hitos de pago, inspección detallada y UI compacta.

## 🎯 Problema Identificado

- **Formularios excesivamente largos:** Paso 1 actual tiene 5 Cards con scroll infinito.
- **Falta de contratación digital:** No hay paso de firma de contrato.
- **Sin selección de opciones:** El flujo es único, no permite elegir servicios.
- **Inspección superficial:** Falta captura de notas, fotos y detalles mecánicos en origen.
- **Pagos desestructurados:** No se sigue el flujo 20% → 50% → 30%.

## 🚀 Nuevo Flujo (8 Pasos)

### 1️⃣ Propuesta de Oferta (Nuevo)
**Objetivo:** El importador presenta el vehículo encontrado (datos iniciales + precio).
- **Rol:** Importador (Crea), Cliente (Revisa).
- **UI:** Card de resumen + Mini-galería de fotos.
- **Campos:**
  - Datos del coche (VIN, Marca, Modelo, KM, Precio Vendedor).
  - Precio final del servicio (Fee importador + Precio coche).
  - Fotos iniciales (Anuncios/Remoto).
  - Link al anuncio original (AutoScout24/Mobile.de).
- **Acción Cliente:** `Ver Detalles` → `Aceptar Oferta` (Pasa a Paso 3).

### 2️⃣ Configuración del Tipo de Importación (Filtro)
**Objetivo:** Definir el alcance del servicio (filtra opciones y precios).
- **Rol:** Cliente (Selecciona).
- **UI:** 3 Cards grandes con iconos y precio estimado.
- **Opciones (Radio):**
  1. **Coche listo para España:**
     - Transporte + TODOS los trámites (ITV, Impuestos, DGT, Placas).
     - Entrega en tu casa.
  2. **Coche como sale en Alemania:**
     - Solo transporte (Llega a tu taller/casa con matricula DE).
     - Más barato, tú haces la matriculación.
  3. **Yo lo voy a recoger:**
     - Sin transporte. El importador solo hace trámites (ITV/DGT/Placas).
     - Apto si conduces a España o recoges en taller de confianza DE.
- **Acción:** Seleccionar opción → Guardar configuración.

### 3️⃣ Formalización y Reserva (Firma Contrato + Pago 1)
**Objetivo:** Cerrar el acuerdo e iniciar la inversión del tiempo del importador.
- **Rol:** Cliente (Paga y Firma).
- **UI:** 2 bloques (Contrato vs Pago).
- **Bloque 1: Contrato:**
  - Upload PDF firmado (Cliente).
  - Upload PDF firmado (Importador).
  - Botón "Firmar Digitalmente" (si integras DocuSign/Typeform).
- **Bloque 2: Pago Reserva (20%):**
  - Importe calculado automáticamente.
  - Datos bancarios (IBAN Importador).
  - Referencia de transferencia.
  - Adjunto comprobante.
- **Acción:** `Confirmar Reserva` → Estado: `RESERVED`. **Importador autorizado a trabajar**.

### 4️⃣ Inspección en Origen (Verificación Física)
**Objetivo:** El importador visita el coche en persona (después del pago de la reserva) y documenta el estado real.
**IMPORTANTE:** El cliente **DEBE** aprobar esta inspección antes de autorizar la compra del coche (50%).
- **Rol:** Importador (Sube), Cliente (Acepta/Rechaza).
- **UI:** **Tabs** para organizar la información.
  - *Tab 1: General:* VIN (Confirmado), Placa, KM Real, Fecha de visita, Ubicación.
  - *Tab 2: Fotos (Galería Etiquetada):*
    - Motor (Capó abierto).
    - Exterior (Daños/Rayones, Chapa/Pintura).
    - Interior (Tapicería, Electrónica).
    - Ruedas (Llantas y Neumáticos).
    - Chasis/Números de serie.
  - *Tab 3: Revisión Mecánica (Checklist):*
    - Frenos (Pastillas/Discos).
    - Suspensión (Amortiguadores).
    - Motor (Ruidos, Fugas, Aceite).
    - Carrocería (Golpes, Puertas/Portón).
    - Neumáticos (Marcado, Profundidad).
  - *Tab 4: Notas y OBD:*
    - Notas libres del importador ("El coche arranca bien pero..." / "El dueño parece..." / "Tiene un pequeño golpe...").
    - Códigos de error OBD (si aplica).
- **Acción Cliente:** `Aprobar Inspección` → Desbloquea Paso 5 (Compra).
- **Acción Cliente:** `Rechazar Inspección` → **Gestión de Reembolso (Ver sección "Política de Reembolso")**.

---

## 💰 Política de Reembolso (Si el cliente RECHAZA en Paso 4)

Es **CRÍTICO** definir qué pasa con la reserva del 20% si el cliente rechaza el coche tras la inspección.

### Escala de Reembolso Basada en el Momento del Rechazo

| Momento del Rechazo | Reembolso | Justificación |
|---------------------|-----------|---------------|
| **Antes de visitar el coche** (Solo con fotos online) | **100%** | El importador solo invirtió tiempo en buscarlo. No hubo gastos. |
| **Después de visita física** (Inspección realizada) | **80%** | El importador viajó, perdió tiempo y gasolina. Se queda el 20% para cubrir gastos. |
| **Después de negociación** (Habló con vendedor) | **60%** | Importador invirtió tiempo extra en negociación. Se queda el 40%. |
| **Después de compra** (Ya compró el coche) | **0% (Negociación)** | El importador ya gastó el dinero del cliente. Hay que vender el coche o aceptar pérdida. |

### Implementación en el Sistema

**Campo en `VehicleImport`:**
- `refund_policy_status`: Enum (`PENDING_CLIENT_DECISION`, `REFUND_PROCESSING`, `REFUND_COMPLETED`, `NO_REFUND`).
- `refund_amount`: Decimal (Monto a devolver).
- `refund_reason`: Text (Por qué rechazó el cliente).

**Flujo UI en Paso 4:**
1. Cliente hace clic en "Rechazar Inspección".
2. **Dialog Modal:** "¿Por qué rechazas este vehículo?" (Dropdown: No es lo que esperaba / Daños graves / Precio muy alto / Otro).
3. **Cálculo Automático:** Sistema calcula el reembolso según el progreso (80% si es post-visita).
4. **Confirmación:** "Vamos a devolverte 1.600€ de 2.000€ (80%). El importador se queda 400€ por la visita realizada."
5. **Acción Importador:** `Procesar Reembolso` → Notificación al departamento financiero.
6. **Estado Final:** La importación se marca como `CANCELLED_BY_CLIENT`.

**Nota:** Si el cliente rechaza, el importador puede **reutilizar** el mismo vehículo para otro cliente (ya tiene la inspección hecha). Esto mitiga la pérdida del 20%.

### 5️⃣ Compra y Transporte
**Objetivo:** Adquirir el vehículo y traerlo a España.
- **Rol:** Importador (Ejecuta), Cliente (Paga 50%).
- **UI:** **Accordions** (Desplegables).
  - *Accordion 1: Transacción de Compra:*
    - Datos del vendedor (Final confirmados).
    - Importe compra (50% del valor del coche).
    - Método de pago (Transferencia/Efectivo).
    - Upload Recibo Compra.
  - *Accordion 2: Documentación Alemana:*
    - Contrato de compraventa firmado (Kaufvertrag).
    - Fahrzeugschein (Permiso circulación DE).
    - Fahrzeugbrief (Título propiedad DE).
    - Certificado de baja temporal (Si aplica).
  - *Accordion 3: Logística:*
    - Transportista / Empresa.
    - Fecha de recogida.
    - Seguro de transporte (Póliza).
  - *Accordion 4: Placas Temporales (Ausfuhrkennzeichen):*
    - Número de placa.
    - Seguro de placa (Carta verde).
    - Fecha caducidad (Foto de la placa).
- **Acción:** `Confirmar Compra y Salida` → Estado: `IN_TRANSIT`. **Cliente notificado para pago 2 (50%).**

### 6️⃣ Gestión Fiscal y Documentación (Dossier)
**Objetivo:** Preparar la documentación necesaria para la ITV y DGT antes de que el coche esté en España.
- **Rol:** Importador (Prepara), Cliente (Revisa).
- **UI:** Grid de 2 Cards.
  - *Card 1: Liquidación de Impuestos:*
    - Cálculo IEDMT (según CO₂ del COC).
    - Cálculo IVA/ITP (según cuantía).
    - Cálculo IVTM (Impuesto municipal).
    - **Total estimado** con breakdown.
    - Upload justificantes de pagos (si ya hechos).
  - *Card 2: Dossier de Documentación (Checklist):*
    - [ ] COC (Certificado de Conformidad).
    - [ ] Fahrzeugschein y Brief.
    - [ ] Factura de compra.
    - [ ] DNI/NIE del cliente (o autorización).
    - [ ] Certificado de residencia (para evitar IVTM si aplica).
    - [ ] Seguro temporal (España).
    - Upload PDF completo del dossier.

### 7️⃣ ITV y Matriculación Española + Pago 2
**Objetivo:** Homologación legal y segundo pago de hito.
- **Rol:** Importador (Gestiona), Cliente (Paga).
- **UI:** Stepper vertical compacto.
  - *Sub-paso 7.1: Reserva ITV:*
    - Fecha y hora cita.
    - Estación ITV asignada.
  - *Sub-paso 7.2: Resultado ITV:*
    - **Aprobado:** Upload Ficha Técnica Española → Continuar.
    - **Favorable:** Upload Ficha Técnica → Continuar.
    - **Desfavorable:**
      - Subir Acta con defectos.
      - Presupuesto reparación (Importe).
      - Cliente debe aprobar presupuesto → Reparar → Pasar ITV de nuevo.
  - *Sub-paso 7.3: Matriculación DGT:*
    - Estado: En trámite / Matriculado.
    - Upload Permiso Circulación Español.
  - *Sub-paso 7.4: Placas y Pago:*
    - Foto placas montadas (comprobación).
    - Pago 2 (según configuración del paso 2).
- **Acción:** `Confirmar Matriculación` → Estado: `REGISTERED`.

### 8️⃣ Entrega y Liquidación Final (Pago 3)
**Objetivo:** Entrega de llaves y liquidación total.
- **Rol:** Importador (Entrega), Cliente (Recibe + Paga Final).
- **UI:** Card "Celebration" con foto principal.
- **Campos:**
  - Fecha de entrega.
  - Ubicación (Importador/Taller/Casa Cliente).
  - Fotos de entrega (Cliente con coche, llaves en mano).
  - Importe final (30% restante o total pendiente).
  - Adjunto recibo final de liquidación.
- **Acción:** `Finalizar Importación` → Estado: `COMPLETED`. Coche se mueve a "Mi Garaje".

---

## 🎨 Mejoras de UX/UI (UI/UX Guidelines)

### Problema: Formularios largos (5+ Cards)
**Solución:**
1.  **Usar Accordions (<details/summary>)** para pasos con sub-secciones (Ej. Paso 5: Transacción y Transporte).
2.  **Usar Tabs** para pasos con tipos de datos distintos (Ej. Paso 4: Fotos vs Notas vs Checklist).
3.  **Grid de 2 columnas** para datos simples (Ej. Paso 6: Impuestos vs Dossier).
4.  **Stepper Vertical** dentro de un paso si tiene secuencia lógica (Ej. Paso 7: Reserva → Resultado → DGT → Placas).
5.  **Cards grandes con iconos** para selecciones únicas (Ej. Paso 2: Tipo de importación).

### Patrón de Interacción
- **Estado Pendiente:** Gris/Blur. Acceso bloqueado (Mensaje: "Completa el paso anterior").
- **Estado Activo:** Borde color #0A3A2F (Green).
- **Estado Completado:** Icono Check + Tachado (Simplificado en stepper).

### Roles y Permisos (UI)
- **Importador:** Puede editar todos los campos menos los pagos del cliente.
- **Cliente:** Puede editar configuración (Paso 2), firmar/pagar (Paso 3), aprobar inspección (Paso 4), y ver el resto.
- **Admin:** Puede editar todo y saltarse pasos (si es necesario).

---

## ✅ Check: ¿Te falta algo?

**Sí, estos detalles críticos deberían añadirse:**

1.  **Chat/Historial por paso:**
    - Cada paso debe tener un botón "Ver historial" o mini-chat.
    - El cliente pregunta "¿Ya tienes la factura?" y el importador responde en el paso 5. Eso debe quedar registrado.

2.  **Gestión de Reparaciones (en Paso 7):**
    - Si la ITV falla (falta freno, foco roto), ¿quién paga?
    - Necesitas un campo: `Coste Reparación: X€` y `Pagado por: Importador/Cliente`.
    - Si el cliente paga, se sumará al pago final.

3.  **Tiempos Estimados (SLA):**
    - Mostrar al cliente: "Tiempo estimado: 5 días" en cada paso.
    - Si excede, marcar en rojo.

4.  **Gestión de Documentos PDF:**
    - Poder descargar el "Dossier de Importación" completo al final (PDF generado con todos los pasos y fotos).

5.  **Notificaciones Push/Email:**
    - Cliente recibe email cuando:
      - Importador sube inspección (Paso 4).
      - Importador aprueba compra (Paso 5).
      - Coche llega a España (Paso 6).
      - ITV lista (Paso 7).
      - Coche listo para entrega (Paso 8).

## 📊 Estructura de Datos Sugerida (Backend)

### Tabla `VehicleImport` (Extensiones)

- `workflow_version` (String): `2.0` para distinguir del viejo.
- `import_type` (Enum): `FULL`, `TRANSPORT_ONLY`, `PAPERWORK_ONLY`.
- `service_options` (JSON): `{ warranty: false, insurance: true }`.
- `payment_schedule` (JSON): `[ { milestone: 'reserve', amount: 2000, status: 'paid' }, { milestone: 'purchase', amount: 5000, status: 'pending' } ]`.
- `inspection_data` (JSON): `{ odometer: 12345, notes: '...', photos: { engine: ['url1', 'url2'], exterior: [...] } }`.
- `itv_result` (JSON): `{ status: 'APPROVED', defects: [], repair_cost: 0 }`.

### Relaciones
- `VehicleImportOffer` (La oferta que el cliente aceptó).
- `VehicleImportContract` (El contrato firmado).
- `ImportPayment` (Historial de pagos).

## 🔄 Migración desde v1.0

1.  **Imports en curso:** Las importaciones `IN_PROGRESS` seguirán en el flujo viejo (6 pasos).
2.  **Nuevas importaciones:** Se crearán con `workflow_version = 2.0` y usarán el Wizard de 8 pasos.
3.  **Detección en Wizard:** El componente `Wizard.vue` detectará la propiedad `workflow_version` del import y cargará los pasos correspondientes dinámicamente.
