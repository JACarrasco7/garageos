<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { Camera } from 'lucide-vue-next'
import BrandModelFields from '@/Components/BrandModelFields.vue'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatKm } from '@/lib/format'
import { newIdempotencyKey } from '@/lib/idempotency'
import {
  dataOriginFields,
  engineKey,
  engineLabel,
  engineLiters,
  fuelLabel,
  fuelTypes,
  mergeLookupData,
  plateFormatError,
  transmissionTypes,
  vinFormatError,
  type DataOrigin,
  type DataOriginField,
  type EngineVariant,
  type LookupExtraField,
} from '@/lib/vehicle'

type Fields = Record<string, string | number | null | undefined>
type EngineField = 'fuel_type' | 'power_hp' | 'engine_cc' | 'emissions_co2'

const props = defineProps<{
  garages: { id: number; name: string }[]
  vehicle?: Fields & { id: number; specs?: Fields | null; data_origin?: Partial<Record<DataOriginField, DataOrigin>> | null }
  cancelUrl: string
  lookupEnabled?: boolean
  prefill?: Record<string, string> | null
  confirmedFields?: string[]
}>()

const text = (value: string | number | null | undefined) => (value === null || value === undefined ? '' : String(value))
// La base de datos devuelve la fecha con hora; el campo solo quiere el día.
const day = (value: string | number | null | undefined) => text(value).slice(0, 10)
const car = props.vehicle
const specs = car?.specs

// Los coches anteriores a este dato no tienen origen: lo que ya estaba relleno es del usuario.
const initialOrigins = (): Partial<Record<DataOriginField, DataOrigin>> => {
  const origins: Partial<Record<DataOriginField, DataOrigin>> = {}
  for (const field of dataOriginFields) {
    const saved = car?.data_origin?.[field]
    const value = field === 'power_hp' || field === 'engine_cc' ? specs?.[field] : car?.[field]
    if (saved) origins[field] = saved
    else if (text(value).trim() !== '') origins[field] = 'usuario'
  }
  return origins
}

const form = useForm({
  confirmar: [] as string[],
  data_origin: initialOrigins(),
  garage_id: car?.garage_id ?? props.garages[0]?.id ?? null,
  plate: text(car?.plate),
  brand: text(car?.brand),
  model: text(car?.model),
  year: text(car?.year),
  fuel_type: text(car?.fuel_type),
  current_km: text(car?.current_km),
  vin: text(car?.vin),
  generation: text(car?.generation),
  commercial_name: text(car?.commercial_name),
  color: text(car?.color),
  registration_date: day(car?.registration_date),
  eco_label: text(car?.eco_label),
  emissions_co2: text(car?.emissions_co2),
  official_consumption: text(car?.official_consumption),
  purchase_date: day(car?.purchase_date),
  purchase_price: text(car?.purchase_price),
  technical_variant: text(specs?.technical_variant),
  engine_code: text(specs?.engine_code),
  engine_cc: text(specs?.engine_cc),
  cylinders: text(specs?.cylinders),
  power_hp: text(specs?.power_hp),
  fiscal_power: text(specs?.fiscal_power),
  torque_nm: text(specs?.torque_nm),
  transmission: text(specs?.transmission),
  drive: text(specs?.drive),
  gears: text(specs?.gears),
  doors: text(specs?.doors),
  seats: text(specs?.seats),
  homologation_code: text(specs?.homologation_code),
  kerb_weight: text(specs?.kerb_weight),
  gross_weight: text(specs?.gross_weight),
  axle_weight_front: text(specs?.axle_weight_front),
  axle_weight_rear: text(specs?.axle_weight_rear),
  trailer_weight_unbraked: text(specs?.trailer_weight_unbraked),
  trailer_weight_braked: text(specs?.trailer_weight_braked),
  length_mm: text(specs?.length_mm),
  width_mm: text(specs?.width_mm),
  height_mm: text(specs?.height_mm),
  wheelbase_mm: text(specs?.wheelbase_mm),
  front_track_mm: text(specs?.front_track_mm),
  rear_track_mm: text(specs?.rear_track_mm),
  tire_size_standard: text(specs?.tire_size_standard),
  tire_size_alternate: text(specs?.tire_size_alternate),
  photo: null as File | null,
  _idempotency_key: car ? '' : newIdempotencyKey(),
})
type Field = keyof ReturnType<typeof form.data>

const ecoLabels = { Zero: 'Cero', ECO: 'ECO', C: 'C', B: 'B' }
const drives = { fwd: 'Delantera', rwd: 'Trasera', '4wd': '4x4', awd: 'Total' }

const error = (field: string) => {
  const errors = form.errors as Record<string, string | undefined>
  return errors[field] ?? errors[`specs.${field}`]
}
const wizardOpen = ref(false)
const wizardStep = ref(0)
const lastWizardStep = 2
const wizardRef = ref<HTMLElement | null>(null)

type FormField = { name: Field; label: string; type?: string; options?: Record<string, string>; step?: string; hint?: string }

const motorFields: FormField[] = [
  { name: 'fuel_type', label: 'Combustible', options: fuelTypes },
  { name: 'power_hp', label: 'Potencia (CV)', type: 'number' },
  { name: 'engine_cc', label: 'Cilindrada (cc)', type: 'number' },
  { name: 'emissions_co2', label: 'CO₂ (g/km)', type: 'number' },
]

const fichaFields: FormField[] = [
  { name: 'commercial_name', label: 'Versión o acabado' },
  { name: 'generation', label: 'Generación' },
  { name: 'transmission', label: 'Cambio', options: transmissionTypes },
  { name: 'drive', label: 'Tracción', options: drives },
  { name: 'doors', label: 'Puertas', type: 'number' },
  { name: 'seats', label: 'Asientos', type: 'number' },
  { name: 'torque_nm', label: 'Par (Nm)', type: 'number' },
  { name: 'official_consumption', label: 'Consumo oficial (l/100 km)', type: 'number', step: '0.1' },
]

const paperFields: FormField[] = [
  { name: 'registration_date', label: 'Primera matriculación', type: 'date', hint: 'Con ella te proponemos la fecha de la ITV.' },
  { name: 'eco_label', label: 'Etiqueta ambiental', options: ecoLabels },
  { name: 'color', label: 'Color' },
  { name: 'purchase_date', label: 'Fecha de compra', type: 'date' },
  { name: 'purchase_price', label: 'Precio de compra (€)', type: 'number', step: '0.01', hint: 'Solo lo ves tú.' },
]

const wizardSteps = [
  { title: 'Motor', fields: motorFields },
  { title: 'Ficha', fields: fichaFields },
  { title: 'Papeles', fields: paperFields },
]

const fieldSteps: Record<string, number> = {
  fuel_type: 0, power_hp: 0, engine_cc: 0, emissions_co2: 0,
  commercial_name: 1, generation: 1, transmission: 1, drive: 1, doors: 1, seats: 1, torque_nm: 1, official_consumption: 1,
  registration_date: 2, eco_label: 2, color: 2, purchase_date: 2, purchase_price: 2,
}

const prefillFields: FormField[] = [
  { name: 'technical_variant', label: 'Versión' },
  { name: 'registration_date', label: 'Primera matriculación', type: 'date' },
  { name: 'engine_code', label: 'Código de motor' },
  { name: 'cylinders', label: 'Cilindros', type: 'number' },
  { name: 'fiscal_power', label: 'Potencia fiscal (CVF)', type: 'number', step: '0.01' },
  { name: 'gears', label: 'Marchas', type: 'number' },
  { name: 'homologation_code', label: 'Homologación' },
  { name: 'kerb_weight', label: 'Tara (kg)', type: 'number' },
  { name: 'gross_weight', label: 'MMA (kg)', type: 'number' },
  { name: 'axle_weight_front', label: 'MMA eje delantero (kg)', type: 'number' },
  { name: 'axle_weight_rear', label: 'MMA eje trasero (kg)', type: 'number' },
  { name: 'trailer_weight_unbraked', label: 'Remolque sin freno (kg)', type: 'number' },
  { name: 'trailer_weight_braked', label: 'Remolque con freno (kg)', type: 'number' },
  { name: 'length_mm', label: 'Largo (mm)', type: 'number' },
  { name: 'width_mm', label: 'Ancho (mm)', type: 'number' },
  { name: 'height_mm', label: 'Alto (mm)', type: 'number' },
  { name: 'wheelbase_mm', label: 'Batalla (mm)', type: 'number' },
  { name: 'front_track_mm', label: 'Vía delantera (mm)', type: 'number' },
  { name: 'rear_track_mm', label: 'Vía trasera (mm)', type: 'number' },
  { name: 'tire_size_standard', label: 'Neumáticos de serie' },
  { name: 'tire_size_alternate', label: 'Neumáticos alternativos' },
]

const details: { title: string; fields: FormField[] }[] = [
  { title: 'Papeles', fields: paperFields },
  {
    title: 'Ficha técnica',
    fields: [
      { name: 'commercial_name', label: 'Versión o acabado' },
      { name: 'generation', label: 'Generación' },
      { name: 'power_hp', label: 'Potencia (CV)', type: 'number' },
      { name: 'engine_cc', label: 'Cilindrada (cc)', type: 'number' },
      { name: 'torque_nm', label: 'Par (Nm)', type: 'number' },
      { name: 'transmission', label: 'Cambio', options: transmissionTypes },
      { name: 'drive', label: 'Tracción', options: drives },
      { name: 'doors', label: 'Puertas', type: 'number' },
      { name: 'seats', label: 'Asientos', type: 'number' },
      { name: 'emissions_co2', label: 'CO₂ (g/km)', type: 'number' },
      { name: 'official_consumption', label: 'Consumo oficial (l/100 km)', type: 'number', step: '0.1' },
    ],
  },
]

const MAX_VISIBLE_ENGINES = 8
const ENGINE_SEARCH_DELAY_MS = 250
const ENGINE_FIELDS: EngineField[] = ['fuel_type', 'power_hp', 'engine_cc', 'emissions_co2']
const MIN_ENGINE_YEAR = 1900
const MAX_ENGINE_YEAR = new Date().getFullYear() + 1
const ENGINE_YEAR_HINT = 'Pon el año para ver los motores'

const engines = ref<EngineVariant[]>([])
const chosenEngineKey = ref<string | null>(null)
const enginesDismissed = ref(false)
const showAllEngines = ref(false)
const engineApplied = ref<Partial<Record<EngineField, string>> | null>(null)
let enginesRequest = 0
let engineTimer: number | undefined

const validYear = computed(() => {
  const raw = String(form.year ?? '').trim()
  if (!/^\d{4}$/.test(raw)) return null
  const year = Number(raw)
  return year >= MIN_ENGINE_YEAR && year <= MAX_ENGINE_YEAR ? year : null
})
const yearHint = computed(() => (validYear.value === null ? ENGINE_YEAR_HINT : undefined))
const canSearchEngines = computed(() => form.brand.trim() !== '' && form.model.trim() !== '' && validYear.value !== null)
const visibleEngines = computed(() => (showAllEngines.value ? engines.value : engines.value.slice(0, MAX_VISIBLE_ENGINES)))
const hasMoreEngines = computed(() => engines.value.length > MAX_VISIBLE_ENGINES)
const showEnginePicker = computed(() => engines.value.length > 0 && !enginesDismissed.value && !wizardOpen.value)
const currentWizardStep = computed(() => wizardSteps[wizardStep.value])

const focusWizard = () => {
  nextTick(() => wizardRef.value?.querySelector<HTMLElement>('input, select, textarea')?.focus())
}

const openWizard = (index = 0) => {
  wizardOpen.value = true
  wizardStep.value = index
  focusWizard()
}

const goToWizardStep = (index: number) => {
  wizardStep.value = index
  focusWizard()
}

const nextStep = () => {
  if (wizardStep.value < lastWizardStep) goToWizardStep(wizardStep.value + 1)
}

const prevStep = () => {
  if (wizardStep.value > 0) goToWizardStep(wizardStep.value - 1)
}

const skipStep = () => {
  if (wizardStep.value < lastWizardStep) goToWizardStep(wizardStep.value + 1)
  else wizardOpen.value = false
}

const engineSearchParams = () => {
  const params: Record<string, string | number> = {
    brand: form.brand.trim(),
    model: form.model.trim(),
    year: validYear.value as number,
  }
  if (form.fuel_type && fuelTypes[form.fuel_type] && engineApplied.value?.fuel_type !== form.fuel_type) {
    params.fuel = form.fuel_type
  }
  return params
}

const loadEngines = async (request: number) => {
  try {
    const response = await fetch(route('api.vehicles.engines', engineSearchParams()), {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
    if (!response.ok) throw new Error(`Error ${response.status}`)
    const data = await response.json()
    if (request !== enginesRequest) return
    engines.value = Array.isArray(data) ? data : []
    reconcileChosenEngine()
    if (!car && engines.value.length === 0 && canSearchEngines.value && !wizardOpen.value) openWizard(0)
  } catch {
    if (request === enginesRequest) {
      engines.value = []
      reconcileChosenEngine()
    }
  }
}

const scheduleEngineSearch = () => {
  const request = ++enginesRequest
  window.clearTimeout(engineTimer)
  if (!canSearchEngines.value) {
    engines.value = []
    reconcileChosenEngine()
    return
  }
  engineTimer = window.setTimeout(() => loadEngines(request), ENGINE_SEARCH_DELAY_MS)
}

const filled = (value: string | number | null | undefined) => text(value).trim() !== ''

const clearEngineAppliedValues = () => {
  if (!engineApplied.value) return
  for (const field of ENGINE_FIELDS) {
    const applied = engineApplied.value[field]
    if (applied !== undefined && form[field] === applied) {
      form[field] = ''
      delete form.data_origin[field]
    }
  }
  engineApplied.value = null
}

const reconcileChosenEngine = () => {
  if (!chosenEngineKey.value) return
  if (engines.value.some((engine) => engineKey(engine) === chosenEngineKey.value)) return
  chosenEngineKey.value = null
  clearEngineAppliedValues()
}

const resetEngineOnCarChange = () => {
  clearEngineAppliedValues()
  chosenEngineKey.value = null
  enginesDismissed.value = false
  showAllEngines.value = false
  engines.value = []
}

const applyEngine = (engine: EngineVariant) => {
  clearEngineAppliedValues()

  const values: Partial<Record<EngineField, string>> = {
    fuel_type: engine.fuel_type,
    power_hp: String(engine.power_cv),
  }
  if (engine.engine_cc !== null) values.engine_cc = String(engine.engine_cc)
  if (engine.co2 !== null) values.emissions_co2 = String(engine.co2)

  const applied: Partial<Record<EngineField, string>> = {}
  for (const [field, value] of Object.entries(values) as [EngineField, string][]) {
    const origin = form.data_origin[field]
    // Un motor solo rellena lo vacío o lo que ya venía del catálogo.
    if (filled(form[field]) && origin !== 'catalogo') continue
    form[field] = value
    form.data_origin[field] = 'catalogo'
    applied[field] = value
  }

  engineApplied.value = applied
  chosenEngineKey.value = engineKey(engine)
}

const lookupLoading = ref(false)
const lookupError = ref<string | null>(null)
const lookupApplied = ref<Partial<Record<DataOriginField, string>> | null>(null)
const lookupChecks = ref<Record<string, { estado: string; motivo?: string | null; opciones?: string[] }>>({})
const lookupConfirmed = ref<Record<string, boolean>>({})
const prefillApplied = ref<Partial<Record<DataOriginField, string>> | null>(null)

const applyLookupData = (data: Record<string, unknown>) => {
  const { campos, ...rest } = data as { campos?: Record<string, { estado: string; motivo?: string | null; opciones?: string[] }> }
  const { values, applied, extras } = mergeLookupData(form as unknown as Record<string, unknown>, form.data_origin, rest)
  for (const [field, value] of Object.entries(values) as [DataOriginField, string][]) {
    form[field] = value
    form.data_origin[field] = 'matricula'
  }
  for (const [field, value] of Object.entries(extras) as [LookupExtraField, string][]) {
    if (!filled(form[field])) form[field] = value
  }
  lookupApplied.value = applied
  lookupChecks.value = campos && typeof campos === 'object' ? campos : {}
  lookupConfirmed.value = Object.fromEntries(Object.keys(lookupChecks.value).map((key) => [key, false]))
}

const runLookup = async () => {
  lookupLoading.value = true
  lookupError.value = null
  try {
    const { data } = await axios.post(route('vehicles.lookup'), { plate: form.plate, vin: form.vin })
    applyLookupData((data ?? {}) as Record<string, unknown>)
  } catch (error) {
    const message = (error as { response?: { data?: { message?: string } } }).response?.data?.message
    lookupError.value = message ?? 'No hemos podido rellenar los datos.'
  } finally {
    lookupLoading.value = false
  }
}

const applyPrefill = (data: Record<string, string>) => {
  const formRecord = form as unknown as Record<string, string | number | null | undefined>
  const applied: Partial<Record<DataOriginField, string>> = {}

  for (const [field, value] of Object.entries(data)) {
    if (!(field in formRecord) || field === 'photo' || value === '') continue
    const current = text(formRecord[field]).trim()
    const origin = form.data_origin[field as DataOriginField]
    if (current !== '' && origin !== 'papeles') continue
    formRecord[field] = value
    if ((dataOriginFields as readonly string[]).includes(field)) {
      form.data_origin[field as DataOriginField] = 'papeles'
      applied[field as DataOriginField] = value
    }
  }

  prefillApplied.value = applied
}

watch(() => props.prefill, (value) => {
  if (value) applyPrefill(value)
})

const trackOrigin = (field: DataOriginField, value: string | number | null | undefined) => {
  if (!filled(value)) {
    delete form.data_origin[field]
    return
  }
  if (form.data_origin[field] === 'usuario') return
  // Lo que acaba de rellenar el motor elegido sigue siendo del catálogo.
  if (form.data_origin[field] === 'catalogo' && engineApplied.value?.[field as EngineField] === text(value)) return
  // Lo rellenado por la consulta de matrícula o bastidor conserva su origen.
  if (form.data_origin[field] === 'matricula' && lookupApplied.value?.[field] === text(value)) return
  // Lo rellenado por la foto de la ficha conserva su origen mientras no se cambie.
  if (form.data_origin[field] === 'papeles' && prefillApplied.value?.[field] === text(value)) return
  form.data_origin[field] = 'usuario'
}

for (const field of dataOriginFields) {
  watch(() => form[field], (value) => trackOrigin(field, value))
}

for (const field of Object.keys(form.data()) as Field[]) {
  watch(() => form.data()[field], () => form.clearErrors(field, `specs.${field}` as unknown as Field))
}

const chooseManually = () => {
  enginesDismissed.value = true
  openWizard(0)
}

watch([() => form.brand, () => form.model], () => {
  resetEngineOnCarChange()
  scheduleEngineSearch()
})
watch([() => form.year, () => form.fuel_type], scheduleEngineSearch)

onMounted(scheduleEngineSearch)
onUnmounted(() => {
  window.clearTimeout(engineTimer)
  enginesRequest++
})

const selectClass = 'h-10 w-full rounded-md border border-input bg-background px-3 text-sm'
const preview = ref<string | null>(null)
const pickPhoto = (files: File[]) => {
  form.photo = files[0] ?? null
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = form.photo ? URL.createObjectURL(form.photo) : null
}

const confirming = ref(false)
const engineSummary = computed(() => {
  const parts: string[] = []
  const power = String(form.power_hp ?? '').trim()
  const cc = Number(form.engine_cc)
  const fuel = form.fuel_type ? fuelLabel(form.fuel_type) : ''
  if (power) parts.push(`${power} CV`)
  if (cc > 0) parts.push(fuel ? `${engineLiters(cc)} ${fuel}` : engineLiters(cc))
  else if (fuel) parts.push(fuel)
  const co2 = String(form.emissions_co2 ?? '').trim()
  if (co2) parts.push(`${co2} g/km CO₂`)
  return parts.length ? parts.join(' · ') : 'Sin indicar'
})
const summary = computed(() => [
  { label: 'Matrícula', value: form.plate ? form.plate.toUpperCase() : '—' },
  { label: 'Marca', value: form.brand || '—' },
  { label: 'Modelo', value: form.model || '—' },
  { label: 'Año', value: text(form.year) || '—' },
  { label: 'Motor', value: engineSummary.value },
  { label: 'Kilómetros', value: form.current_km !== '' ? formatKm(Number(form.current_km)) : '—' },
])

const focusErrorStep = () => {
  confirming.value = false
  if (car) return
  const keys = Object.keys(form.errors).map((key) => key.replace(/^specs\./, ''))
  const stepIndex = keys.map((key) => fieldSteps[key]).find((index) => index !== undefined)
  if (stepIndex !== undefined) {
    enginesDismissed.value = true
    openWizard(stepIndex)
  }
}

const save = () => {
  if (form.processing) return
  const confirmed = Object.entries(lookupConfirmed.value).filter(([, value]) => value).map(([key]) => key)
  form.confirmar = [...new Set([...(props.confirmedFields ?? []), ...confirmed])]
  const options = {
    onError: focusErrorStep,
  }
  if (car) form.put(route('vehicles.update', car.id), options)
  else form.post(route('vehicles.store'), options)
}

const submit = () => {
  if (car) {
    save()
    return
  }
  form.clearErrors('plate', 'vin')
  const plateError = plateFormatError(form.plate)
  const vinError = vinFormatError(form.vin)
  if (plateError) form.setError('plate', plateError)
  if (vinError) form.setError('vin', vinError)
  if (plateError || vinError) return
  confirming.value = true
}
</script>

<template>
  <form class="space-y-4" @submit.prevent="submit">
    <div v-if="garages.length > 1" class="space-y-2">
      <Label for="garage_id">Garaje</Label>
      <select id="garage_id" v-model="form.garage_id" :class="selectClass">
        <option v-for="garage in garages" :key="garage.id" :value="garage.id">{{ garage.name }}</option>
      </select>
      <p v-if="error('garage_id')" class="text-sm text-destructive">{{ error('garage_id') }}</p>
    </div>

    <div class="space-y-2">
      <div class="grid gap-4 sm:grid-cols-2">
        <div class="space-y-2">
          <Label for="plate">Matrícula</Label>
          <div class="flex h-14 w-full max-w-72 overflow-hidden rounded-lg border-2 border-input bg-white focus-within:border-primary">
            <span class="flex w-9 items-end justify-center bg-plate pb-2 font-display text-sm font-semibold text-white" aria-hidden="true">E</span>
            <input
              id="plate"
              v-model="form.plate"
              required
              maxlength="10"
              autocomplete="off"
              placeholder="1234 BCD"
              class="min-w-0 flex-1 bg-white px-3 text-center font-display text-2xl font-semibold uppercase tracking-widest text-slate-900 outline-none placeholder:text-slate-300"
            />
          </div>
          <p v-if="error('plate')" class="text-sm text-destructive">{{ error('plate') }}</p>
        </div>
        <div class="space-y-2">
          <Label for="vin">Bastidor (opcional)</Label>
          <Input
            id="vin"
            v-model="form.vin"
            maxlength="17"
            autocomplete="off"
            placeholder="17 caracteres"
            class="font-mono uppercase"
          />
          <p v-if="error('vin')" class="text-sm text-destructive">{{ error('vin') }}</p>
        </div>
      </div>
      <div v-if="lookupEnabled" class="flex flex-wrap items-center gap-3">
        <Button
          type="button"
          variant="outline"
          :disabled="lookupLoading || (!form.plate.trim() && !form.vin.trim())"
          @click="runLookup"
        >
          {{ lookupLoading ? 'Buscando…' : 'Rellenar datos' }}
        </Button>
        <p v-if="lookupError" class="text-sm text-destructive">{{ lookupError }}</p>
        <div v-if="Object.keys(lookupChecks).length" class="w-full space-y-2 rounded-lg border border-amber-500 bg-amber-50/60 p-3 text-sm">
          <p class="font-medium">Revisa estos datos de la consulta:</p>
          <ul class="list-disc space-y-1 pl-5">
            <li v-for="(check, key) in lookupChecks" :key="key">
              {{ check.motivo }}
              <label v-if="check.estado === 'dudoso'" class="ml-2 inline-flex items-center gap-1">
                <input v-model="lookupConfirmed[key]" type="checkbox" /> Confirmar
              </label>
            </li>
          </ul>
        </div>
        <p class="w-full text-xs text-muted-foreground">
          Al pulsar «Rellenar datos», la matrícula o el bastidor se envían a un servicio externo de datos de vehículos.
        </p>
      </div>
    </div>

    <BrandModelFields v-model:brand="form.brand" v-model:model="form.model" :year="form.year" :errors="form.errors" :model-hint="yearHint" :columns="3">
      <template #middle>
        <div class="space-y-2">
          <Label for="year">Año</Label>
          <Input id="year" v-model="form.year" type="number" inputmode="numeric" :min="MIN_ENGINE_YEAR" :max="MAX_ENGINE_YEAR" required />
          <p v-if="error('year')" class="text-sm text-destructive">{{ error('year') }}</p>
        </div>
      </template>
    </BrandModelFields>

    <section v-if="showEnginePicker" class="space-y-3 rounded-xl border border-border bg-muted/40 p-4">
      <div class="space-y-1">
        <p class="font-semibold">¿Qué motor lleva?</p>
        <p class="text-sm text-muted-foreground">Elige el más parecido y podrás ajustar los datos.</p>
      </div>
      <div class="grid gap-2 sm:grid-cols-2">
        <Button
          v-for="engine in visibleEngines"
          :key="engineKey(engine)"
          type="button"
          :variant="chosenEngineKey === engineKey(engine) ? 'default' : 'outline'"
          class="h-auto justify-start whitespace-normal px-4 py-3 text-left"
          @click="applyEngine(engine)"
        >
          {{ engineLabel(engine) }}
        </Button>
      </div>
      <div class="flex flex-wrap items-center gap-4">
        <Button v-if="hasMoreEngines && !showAllEngines" type="button" variant="secondary" @click="showAllEngines = true">Ver más</Button>
        <Button type="button" variant="link" class="h-auto px-0" @click="chooseManually">No sé cuál es / no está</Button>
      </div>
    </section>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
      <div v-if="vehicle" class="space-y-2">
        <Label for="fuel_type">Combustible</Label>
        <select id="fuel_type" v-model="form.fuel_type" required :class="selectClass">
          <option value="" disabled>Elige uno</option>
          <option v-for="(label, value) in fuelTypes" :key="value" :value="value">{{ label }}</option>
        </select>
        <p v-if="error('fuel_type')" class="text-sm text-destructive">{{ error('fuel_type') }}</p>
      </div>
      <div class="space-y-2">
        <Label for="current_km">Kilómetros</Label>
        <Input id="current_km" v-model="form.current_km" type="number" inputmode="numeric" min="0" required />
        <p v-if="error('current_km')" class="text-sm text-destructive">{{ error('current_km') }}</p>
      </div>
    </div>

    <div v-if="!vehicle" class="space-y-2">
      <div class="flex flex-wrap items-center justify-center gap-3 rounded-xl border-2 border-dashed border-input p-3 text-sm">
        <img v-if="preview" :src="preview" alt="" class="max-h-24 rounded-lg object-cover" />
        <Camera v-else class="h-6 w-6 text-muted-foreground" />
        <span class="font-medium">{{ preview ? 'Cambiar la foto del coche' : 'Foto del coche (opcional)' }}</span>
        <FileSourcePicker @select="pickPhoto" />
      </div>
      <p v-if="error('photo')" class="text-sm text-destructive">{{ error('photo') }}</p>
    </div>

    <Button v-if="!vehicle && !wizardOpen" type="button" variant="outline" @click="openWizard(0)">Añadir más datos</Button>

    <section v-if="!vehicle && wizardOpen" ref="wizardRef" class="space-y-3 rounded-xl border border-border p-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-muted-foreground">Paso {{ wizardStep + 1 }} de 3</p>
        <p class="font-semibold">{{ currentWizardStep.title }}</p>
      </div>
      <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        <div v-for="field in currentWizardStep.fields" :key="field.name" class="space-y-2">
          <Label :for="`wizard-${field.name}`">{{ field.label }}</Label>
          <select
            v-if="field.options"
            :id="`wizard-${field.name}`"
            v-model="form[field.name]"
            :required="field.name === 'fuel_type'"
            :class="selectClass"
          >
            <option value="" :disabled="field.name === 'fuel_type'">{{ field.name === 'fuel_type' ? 'Elige uno' : 'Sin indicar' }}</option>
            <option v-for="(label, value) in field.options" :key="value" :value="value">{{ label }}</option>
          </select>
          <Input
            v-else
            :id="`wizard-${field.name}`"
            v-model="form[field.name] as string"
            :type="field.type ?? 'text'"
            :step="field.step"
          />
          <p v-if="field.hint" class="text-xs text-muted-foreground">{{ field.hint }}</p>
          <p v-if="error(field.name)" class="text-sm text-destructive">{{ error(field.name) }}</p>
        </div>
      </div>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <Button type="button" variant="ghost" :disabled="wizardStep === 0" @click="prevStep">Atrás</Button>
        <div class="flex gap-2">
          <Button type="button" variant="outline" @click="skipStep">Saltar</Button>
          <Button v-if="wizardStep < lastWizardStep" type="button" @click="nextStep">Siguiente</Button>
        </div>
      </div>
    </section>

    <section v-if="!vehicle && prefill" class="space-y-3 rounded-xl border border-border p-3">
      <p class="text-sm font-semibold">Datos leídos de la ficha (puedes cambiarlos)</p>
      <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        <div v-for="field in prefillFields" :key="field.name" class="space-y-2">
          <Label :for="`prefill-${field.name}`">{{ field.label }}</Label>
          <Input
            :id="`prefill-${field.name}`"
            v-model="form[field.name] as string"
            :type="field.type ?? 'text'"
            :step="field.step"
          />
          <p v-if="error(field.name)" class="text-sm text-destructive">{{ error(field.name) }}</p>
        </div>
      </div>
    </section>

    <template v-if="vehicle">
      <fieldset v-for="group in details" :key="group.title" class="space-y-4 border-t border-border pt-5">
        <legend class="float-left mb-4 w-full font-semibold">{{ group.title }}</legend>
        <div class="clear-both grid gap-4 sm:grid-cols-2">
          <div v-for="field in group.fields" :key="field.name" class="space-y-2">
            <Label :for="field.name">{{ field.label }}</Label>
            <select v-if="field.options" :id="field.name" v-model="form[field.name]" :class="selectClass">
              <option value="">Sin indicar</option>
              <option v-for="(label, value) in field.options" :key="value" :value="value">{{ label }}</option>
            </select>
            <Input v-else :id="field.name" v-model="form[field.name] as string" :type="field.type ?? 'text'" :step="field.step" />
            <p v-if="field.hint" class="text-xs text-muted-foreground">{{ field.hint }}</p>
            <p v-if="error(field.name)" class="text-sm text-destructive">{{ error(field.name) }}</p>
          </div>
        </div>
      </fieldset>
    </template>

    <div class="flex flex-wrap justify-end gap-3">
      <Button as-child variant="ghost"><Link :href="cancelUrl">Cancelar</Link></Button>
      <Button type="submit" :disabled="form.processing">{{ vehicle ? 'Guardar' : 'Añadir coche' }}</Button>
    </div>

    <Dialog v-if="!vehicle" v-model:open="confirming">
      <DialogContent class="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>¿Es este tu coche?</DialogTitle>
          <DialogDescription>Revisa los datos antes de guardarlo.</DialogDescription>
        </DialogHeader>
        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
          <template v-for="row in summary" :key="row.label">
            <dt class="text-muted-foreground">{{ row.label }}</dt>
            <dd class="font-medium">{{ row.value }}</dd>
          </template>
        </dl>
        <div class="flex flex-wrap justify-end gap-3">
          <Button type="button" variant="ghost" @click="confirming = false">Corregir</Button>
          <Button type="button" :disabled="form.processing" @click="save">Guardar</Button>
        </div>
      </DialogContent>
    </Dialog>
  </form>
</template>
