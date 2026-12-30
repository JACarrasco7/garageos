<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { ClipboardList, Pencil } from 'lucide-vue-next'
import PageCard from '@/Components/PageCard.vue'
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { driveTypes, transmissionTypes, type DataOrigin, type DataOriginField } from '@/lib/vehicle'

type SpecValue = string | number | null | undefined

interface TechnicalSpecs {
  technical_variant?: SpecValue
  engine_code?: SpecValue
  engine_cc?: SpecValue
  cylinders?: SpecValue
  power_hp?: SpecValue
  fiscal_power?: SpecValue
  torque_nm?: SpecValue
  transmission?: SpecValue
  drive?: SpecValue
  gears?: SpecValue
  doors?: SpecValue
  seats?: SpecValue
  homologation_code?: SpecValue
  kerb_weight?: SpecValue
  gross_weight?: SpecValue
  axle_weight_front?: SpecValue
  axle_weight_rear?: SpecValue
  trailer_weight_unbraked?: SpecValue
  trailer_weight_braked?: SpecValue
  length_mm?: SpecValue
  width_mm?: SpecValue
  height_mm?: SpecValue
  wheelbase_mm?: SpecValue
  front_track_mm?: SpecValue
  rear_track_mm?: SpecValue
  tire_size_standard?: SpecValue
  tire_size_alternate?: SpecValue
}

const props = defineProps<{
  vehicleId: number
  specs: TechnicalSpecs | null
  dataOrigin?: Partial<Record<DataOriginField, DataOrigin>> | null
}>()

const emptyForm = () => ({
  technical_variant: '',
  engine_code: '',
  engine_cc: '',
  cylinders: '',
  power_hp: '',
  fiscal_power: '',
  torque_nm: '',
  transmission: '',
  drive: '',
  gears: '',
  doors: '',
  seats: '',
  homologation_code: '',
  kerb_weight: '',
  gross_weight: '',
  axle_weight_front: '',
  axle_weight_rear: '',
  trailer_weight_unbraked: '',
  trailer_weight_braked: '',
  length_mm: '',
  width_mm: '',
  height_mm: '',
  wheelbase_mm: '',
  front_track_mm: '',
  rear_track_mm: '',
  tire_size_standard: '',
  tire_size_alternate: '',
})

type SpecField = keyof ReturnType<typeof emptyForm>

interface FieldDef {
  name: SpecField
  label: string
  input?: 'integer' | 'decimal'
  options?: Record<string, string>
  maxlength?: number
}

const groups: { title: string; fields: FieldDef[] }[] = [
  {
    title: 'Motor',
    fields: [
      { name: 'technical_variant', label: 'Versión o variante', maxlength: 100 },
      { name: 'engine_code', label: 'Código de motor', maxlength: 30 },
      { name: 'engine_cc', label: 'Cilindrada (cc)', input: 'integer' },
      { name: 'cylinders', label: 'Cilindros', input: 'integer' },
      { name: 'power_hp', label: 'Potencia (CV)', input: 'integer' },
      { name: 'fiscal_power', label: 'Potencia fiscal (CVF)', input: 'decimal' },
      { name: 'torque_nm', label: 'Par motor (Nm)', input: 'integer' },
      { name: 'transmission', label: 'Cambio', options: transmissionTypes },
      { name: 'gears', label: 'Número de marchas', input: 'integer' },
      { name: 'drive', label: 'Tracción', options: driveTypes },
      { name: 'doors', label: 'Puertas', input: 'integer' },
      { name: 'seats', label: 'Plazas', input: 'integer' },
      { name: 'homologation_code', label: 'Contraseña de homologación', maxlength: 60 },
    ],
  },
  {
    title: 'Pesos',
    fields: [
      { name: 'kerb_weight', label: 'Tara (kg)', input: 'integer' },
      { name: 'gross_weight', label: 'MMA (kg)', input: 'integer' },
      { name: 'axle_weight_front', label: 'MMA eje delantero (kg)', input: 'integer' },
      { name: 'axle_weight_rear', label: 'MMA eje trasero (kg)', input: 'integer' },
      { name: 'trailer_weight_unbraked', label: 'Remolque sin freno (kg)', input: 'integer' },
      { name: 'trailer_weight_braked', label: 'Remolque con freno (kg)', input: 'integer' },
    ],
  },
  {
    title: 'Medidas',
    fields: [
      { name: 'length_mm', label: 'Largo (mm)', input: 'integer' },
      { name: 'width_mm', label: 'Ancho (mm)', input: 'integer' },
      { name: 'height_mm', label: 'Alto (mm)', input: 'integer' },
      { name: 'wheelbase_mm', label: 'Batalla (mm)', input: 'integer' },
      { name: 'front_track_mm', label: 'Vía delantera (mm)', input: 'integer' },
      { name: 'rear_track_mm', label: 'Vía trasera (mm)', input: 'integer' },
    ],
  },
  {
    title: 'Neumáticos',
    fields: [
      { name: 'tire_size_standard', label: 'Neumáticos de serie', maxlength: 120 },
      { name: 'tire_size_alternate', label: 'Neumáticos alternativos', maxlength: 120 },
    ],
  },
]

const editing = ref(false)
const form = useForm(emptyForm())

const hasValue = (value: SpecValue) => value !== null && value !== undefined && String(value).trim() !== ''

const fillForm = () => {
  const specs = props.specs ?? {}

  for (const field of Object.keys(emptyForm()) as SpecField[]) {
    const value = specs[field]
    form[field] = hasValue(value) ? String(value).replace('.', ',') : ''
  }
}

fillForm()

const formatValue = (field: FieldDef): string | null => {
  const raw = props.specs?.[field.name]
  if (!hasValue(raw)) return null

  const text = String(raw)

  if (field.options) return field.options[text] ?? text
  if (field.input === 'integer') {
    const number = Number(text)
    return Number.isFinite(number) ? number.toLocaleString('es-ES') : text
  }
  if (field.input === 'decimal') return text.replace('.', ',')

  return text
}

const fromCatalog = (field: SpecField) => (field === 'engine_cc' || field === 'power_hp') && props.dataOrigin?.[field] === 'catalogo'

const groupsWithRows = computed(() => groups
  .map((group) => ({
    title: group.title,
    rows: group.fields
      .map((field) => ({ label: field.label, value: formatValue(field), catalog: fromCatalog(field.name) }))
      .filter((row): row is { label: string; value: string; catalog: boolean } => row.value !== null),
  }))
  .filter((group) => group.rows.length > 0))

const hasData = computed(() => groupsWithRows.value.length > 0)
const selectClass = 'h-10 w-full rounded-md border border-input bg-background px-3 text-sm'

const startEditing = () => {
  fillForm()
  form.clearErrors()
  editing.value = true
}

const submit = () => {
  form.put(route('vehicles.specs.update', props.vehicleId), {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      editing.value = false
    },
  })
}
</script>

<template>
  <PageCard class="specs-tab">
    <template #title>
      <CardHeader class="flex flex-row items-center justify-between gap-3 pb-3">
        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
          <ClipboardList class="h-5 w-5" />
          Ficha técnica
        </CardTitle>
        <Button v-if="hasData && !editing" type="button" size="sm" variant="outline" @click="startEditing">
          <Pencil class="h-4 w-4" /> Editar
        </Button>
      </CardHeader>
    </template>

    <CardContent>
      <form v-if="editing" class="space-y-6" @submit.prevent="submit">
        <div v-for="group in groups" :key="group.title" class="space-y-3">
          <h3 class="text-sm font-semibold">{{ group.title }}</h3>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div v-for="field in group.fields" :key="field.name" class="space-y-2">
              <Label :for="`spec-${field.name}`">{{ field.label }}</Label>
              <select
                v-if="field.options"
                :id="`spec-${field.name}`"
                v-model="form[field.name]"
                :class="selectClass"
              >
                <option value="">Sin indicar</option>
                <option v-for="(label, value) in field.options" :key="value" :value="value">{{ label }}</option>
              </select>
              <Input
                v-else
                :id="`spec-${field.name}`"
                v-model="form[field.name] as string"
                :type="field.input === 'integer' ? 'number' : 'text'"
                :inputmode="field.input === 'integer' ? 'numeric' : field.input === 'decimal' ? 'decimal' : undefined"
                :maxlength="field.maxlength"
              />
              <p v-if="form.errors[field.name]" class="text-sm text-destructive">{{ form.errors[field.name] }}</p>
            </div>
          </div>
        </div>

        <div class="flex justify-end gap-2">
          <Button type="button" variant="ghost" @click="editing = false">Cancelar</Button>
          <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Guardar' }}</Button>
        </div>
      </form>

      <div v-else-if="hasData" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div v-for="group in groupsWithRows" :key="group.title" class="space-y-1.5 text-sm">
          <h3 class="font-semibold">{{ group.title }}</h3>
          <dl class="space-y-1">
            <div v-for="row in group.rows" :key="row.label" class="flex justify-between gap-3">
              <dt class="text-muted-foreground">
                {{ row.label }}
                <span v-if="row.catalog" class="ml-1.5 text-[11px] font-normal text-muted-foreground/80">catálogo</span>
              </dt>
              <dd class="text-right font-medium">{{ row.value }}</dd>
            </div>
          </dl>
        </div>
      </div>

      <div v-else class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="max-w-prose text-sm text-muted-foreground">
          Todavía no has rellenado la ficha técnica. Mira el informe de la ITV o el permiso de circulación:
          ahí vienen la tara, las medidas, los neumáticos y los pesos. Así tendrás a mano los datos que piden
          cuando compres recambios o neumáticos.
        </p>
        <Button type="button" size="sm" @click="startEditing">Rellenar ficha técnica</Button>
      </div>
    </CardContent>
  </PageCard>
</template>
