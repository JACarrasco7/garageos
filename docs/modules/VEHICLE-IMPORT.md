# Módulo VehicleImport

> Sistema completo de importación de vehículos Alemania → España con sourcing, pagos por hitos y ejecución.

---

## 🎯 Resumen Ejecutivo

El módulo permite a los clientes importar vehículos de Alemania a España con total transparencia y seguridad financiera. El flujo se divide en dos fases:

1. **Sourcing (Previo al Wizard):** El cliente solicita un tipo de vehículo → Los importadores ofertan vehículos concretos → Se firma contrato → Se paga la reserva (20%).
2. **Ejecución (Wizard de 7 Pasos):** El importador busca y verifica el coche → Lo compra → Lo transporta → Lo tramita (ITV, Impuestos, DGT, Placas) → Se paga al entregar (30%).

**Diferencia clave:** La verificación del vehículo ocurre ANTES de pagar la compra mayoritaria (50%). El cliente aprueba el vehículo basándose en un informe de verificación detallado antes de desembolsar el pago principal.

---

## 📋 Visión General del Flujo

El módulo se divide en dos fases principales: **Sourcing** (búsqueda y contrato) y **Ejecución** (tramitación física y legal).

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                             FASE 1: SOURCING                                │
│  (Cliente solicita → Importador oferta → Contrato → Pago Reserva)          │
└─────────────────────────────────────────────────────────────────────────────┘
      ↓                           ↓                          ↓
 [VehicleImportRequest] → [VehicleImportOffer] → [ImportContract]
      ↓                           ↓                          ↓
  Cliente busca        Importador ofrece      Pago H1 (20%)
  vehículo específico   vehículos disponibles  al firmar

┌─────────────────────────────────────────────────────────────────────────────┐
│                           FASE 2: EJECUCIÓN (Wizard)                         │
│               (Búsqueda/Verificación → Trámites → Entrega)                   │
└─────────────────────────────────────────────────────────────────────────────┘
      ↓                          ↓                           ↓
 [Verificación] → [Transporte → ITV → Impuestos → DGT → Placas] → [Entrega]
      ↓                          ↓                           ↓
 Importador         Proceso legal DE→ES           Pago H3 (30%)
 encuentra coche    (Wizard 6 pasos)              al recibir
      ↓                          ↓
 Pago H2 (50%)               Creación Vehicle
 (compra verificada)          en "Mi garaje"
```

### Fase 1: Sourcing (Antes del Wizard)

1. **VehicleImportRequest**: El cliente define qué vehículo quiere (marca, modelo, presupuesto, etc.).
2. **VehicleImportOffer**: Los importadores ofertan vehículos concretos que cumplen los criterios.
3. **ImportContract**: El cliente acepta una oferta y se firma el contrato de importación.
4. **Pago H1 (Reserva)**: 20% del total. Compromete al cliente y cubre gastos de búsqueda del importador.

### Fase 2: Ejecución (El Wizard de 7 Pasos)

El wizard inicia cuando el importador ha firmado el contrato con el cliente y debe buscar y tramitar el vehículo.

1. **VERIFICATION** - Búsqueda y verificación del vehículo (Crítico - antes de pagar)
   - Importador busca el coche según los criterios de la oferta
   - Sube fotos y documentos (COC, Ficha Técnica DE, ITV DE)
   - Sistema genera "Informe de Verificación" (Carfax mejorado)
   - Cliente revisa el informe y aprueba
   - **Evento:** `verification_status = 'CERTIFIED'` → Pago H2 (50%)

2. **PURCHASE** - Confirmación de compra en Alemania
   - Subir contrato de compraventa DE (Kaufvertrag)
   - Verificación de identidad del vendedor
   - Confirmación de VIN y placa original
   - Inicio de trámites de exportación

3. **TRANSPORT** - Transporte a España
   - Gestión de placas temporales (Ausfuhrkennzeichen)
   - Tracking logístico con eventos
   - Seguro de transporte
   - Fecha de llegada

4. **ITV_INSPECTION** - ITV de importación
   - Cita ITV
   - Ficha técnica española
   - Homologación si no hay COC
   - **Evento:** ITV aprobada → Preparar impuestos

5. **TAXES** - Liquidación de impuestos
   - IEDMT (según CO₂)
   - IVA o ITP
   - IVTM

6. **DGT_REGISTRATION** - Matriculación DGT
   - Documentación completa

7. **PLATES** - Placas físicas
   - Montaje placas definitivas
   - **Evento:** Entrega confirmada → Pago H3 (30%)

---

## 📁 Estructura

```
app/Modules/VehicleImport/
├── Models/
│   ├── VehicleImport.php
│   ├── VehicleImportRequest.php
│   ├── VehicleImportOffer.php
│   ├── ImportDocument.php
│   └── TemporaryPlate.php
├── Actions/
│   ├── ImportValuationAction.php
│   ├── AdvanceImportStepAction.php
│   ├── UploadImportDocumentAction.php
│   ├── CreateVehicleImportRequestAction.php
│   ├── AddImportRequestCommentAction.php
│   ├── CreateImportOfferAction.php
│   ├── AcceptImportOfferAction.php
│   ├── RejectImportOfferAction.php
│   ├── ListPublicVehiclesAction.php
│   └── ...
├── Services/
│   └── IedmtCalculatorService.php
├── Enums/
│   └── ImportStep.php            # PURCHASE, TRANSPORT, ITV, TAXES, DGT, PLATES
├── Content/                       # Markdown por paso
│   ├── purchase.md
│   ├── transport.md
│   ├── itv_inspection.md
│   ├── taxes.md
│   ├── dgt_registration.md
│   └── plates.md
├── Events/
│   ├── ImportStepCompleted.php
│   └── TemporaryPlateExpiringSoon.php
├── Jobs/
│   ├── CheckTemporaryPlateExpiryJob.php
│   └── SendPlateExpiryReminderJob.php
├── Http/
│   ├── Controllers/
│   │   ├── VehicleImportController.php
│   │   ├── VehicleImportRequestController.php
│   │   ├── VehicleImportOfferController.php
│   │   └── PublicVehiclePortfolioController.php
│   ├── Requests/
│   └── Resources/
└── Console/
    └── CheckTemporaryPlateExpiryCommand.php
```

---

## 🔄 Flujo Completo

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                             FASE 1: SOURCING                                │
│  (Fuera del Wizard)                                                           │
└─────────────────────────────────────────────────────────────────────────────┘
      Solicitud → Oferta → Contrato → Verificación → Aprobación
           ↓          ↓         ↓            ↓             ↓
        H1 (20%)  Importador  Pago H1    Informe      Pago H2
                 ofrece       firmado    certificado    (50%)

┌─────────────────────────────────────────────────────────────────────────────┐
│                           FASE 2: EJECUCIÓN (Wizard)                         │
│               (6 pasos oficiales según trámite legal DE→ES)                  │
└─────────────────────────────────────────────────────────────────────────────┘
  PURCHASE → TRANSPORT → ITV_INSPECTION → TAXES → DGT_REGISTRATION → PLATES
     ↓          ↓              ↓              ↓          ↓              ↓
  Compra    Placas        ITV           IEDMT       Matriculación   Placas ES
  en DE     temporales    España        + ITP        DGT           → Pago H3
                                                                                 (30%)
```

## 🗂️ Estructura de Archivos (Frontend)

```
resources/js/Pages/Import/
├── Wizard.vue                          # Wizard principal de 6 pasos
├── WizardSteps/
│   ├── Purchase.vue                    # Paso 1: Compra en Alemania
│   ├── Transport.vue                   # Paso 2: Transporte a España
│   ├── ItvInspection.vue               # Paso 3: ITV de importación
│   ├── Taxes.vue                       # Paso 4: Liquidación de impuestos
│   ├── DgtRegistration.vue             # Paso 5: Matriculación DGT
│   └── Plates.vue                      # Paso 6: Placas físicas

resources/js/Components/
└── VehicleVerificationInfo.vue         # Componente de verificación (FASE 1)
```

## 📋 Pasos del Wizard (FASE 2)

1. **PURCHASE** - Compra en Alemania
   - Contrato de compraventa (Kaufvertrag)
   - Factura oficial (Rechnung)
   - Datos del vendedor
   - CoC si está disponible

2. **TRANSPORT** - Transporte a España
   - Placas temporales (Ausfuhrkennzeichen)
   - Tracking logístico
   - Fecha de llegada

3. **ITV_INSPECTION** - ITV de importación
   - Cita ITV
   - Ficha técnica española
   - Homologación si no hay COC
   - **Evento:** ITV aprobada → Preparar impuestos

4. **TAXES** - Liquidación de impuestos
   - IEDMT (según CO₂)
   - IVA o ITP
   - IVTM

5. **DGT_REGISTRATION** - Matriculación DGT
   - Documentación completa
   - Permiso de circulación
   - Tarjeta ITV

6. **PLATES** - Placas físicas
   - Montaje placas definitivas
   - **Evento:** Entrega confirmada → Pago H3 (30%)
   - Tasa DGT (~52€)

6. **PLATES** - Placas físicas definitivas
   - Matrícula española generada
   - Fotos finales

---

## 💰 Cálculo de Impuestos (IedmtCalculatorService)

```php
use App\Modules\VehicleImport\Services\IedmtCalculatorService;

$service = app(IedmtCalculatorService::class);
$result = $service->calculate([
    'purchase_price' => 18000,
    'year' => 2019,
    'co2_emissions' => 160,
    'origin_country' => 'DE',
    'is_new' => false,
]);

// Result:
// [
//   'iedmt' => 955.50,
//   'itp' => 1800.00,
//   'total' => 2755.50,
//   'breakdown' => [...]
// ]
```

---

## ⏰ Alertas de Caducidad

- **Job diario:** `CheckTemporaryPlateExpiryJob`
- **Recordatorios:** 7, 3, 1 días antes de expirar
- **Email + notificación in-app**

---

## 🌐 API Endpoints

```http
# Público (portfolio)
GET  /api/v1/public/imports/vehicles

# Autenticado
GET    /imports
POST   /imports
GET    /imports/{id}
PUT    /imports/{id}/step
POST   /imports/{id}/documents
POST   /imports/{id}/plates

# Requests (solicitudes a gestorías)
GET    /imports/requests
POST   /imports/requests
POST   /imports/requests/{id}/offers
POST   /imports/requests/{id}/accept
```

---

## 🔗 Documentos relacionados

- [Guía completa DE→ES](../modules/VEHICLE-IMPORT-GUIDE.md)
- [Plan de sourcing](../modules/VEHICLE-IMPORT-PLAN.md)
- [URLs oficiales DGT, Hacienda](https://sede.dgt.gob.es)
