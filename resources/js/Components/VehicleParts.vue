<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Pencil, Wrench } from 'lucide-vue-next'
import PageCard from '@/Components/PageCard.vue'
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

interface Parts {
  oil_spec?: string | null
  oil_liters?: number | null
  filter_oil?: string | null
  filter_air?: string | null
  filter_cabin?: string | null
  filter_fuel?: string | null
  tire_front?: string | null
  tire_rear?: string | null
  pressure_front?: number | null
  pressure_rear?: number | null
  battery_ah?: number | null
  battery_cranking_amps?: number | null
  wipers?: string | null
  notes?: string | null
}

const props = withDefaults(defineProps<{
  vehicleId: number
  parts: Parts | null
  readOnly?: boolean
}>(), { readOnly: false })

const editing = ref(false)

const form = useForm({
  oil_spec: '',
  oil_liters: '',
  filter_oil: '',
  filter_air: '',
  filter_cabin: '',
  filter_fuel: '',
  tire_front: '',
  tire_rear: '',
  pressure_front: '',
  pressure_rear: '',
  battery_ah: '',
  battery_cranking_amps: '',
  wipers: '',
  notes: '',
})

const toText = (value: string | number | null | undefined) =>
  value === null || value === undefined ? '' : String(value).replace('.', ',')

const fillForm = () => {
  form.oil_spec = props.parts?.oil_spec ?? ''
  form.oil_liters = toText(props.parts?.oil_liters)
  form.filter_oil = props.parts?.filter_oil ?? ''
  form.filter_air = props.parts?.filter_air ?? ''
  form.filter_cabin = props.parts?.filter_cabin ?? ''
  form.filter_fuel = props.parts?.filter_fuel ?? ''
  form.tire_front = props.parts?.tire_front ?? ''
  form.tire_rear = props.parts?.tire_rear ?? ''
  form.pressure_front = toText(props.parts?.pressure_front)
  form.pressure_rear = toText(props.parts?.pressure_rear)
  form.battery_ah = toText(props.parts?.battery_ah)
  form.battery_cranking_amps = toText(props.parts?.battery_cranking_amps)
  form.wipers = props.parts?.wipers ?? ''
  form.notes = props.parts?.notes ?? ''
}

fillForm()

const hasData = computed(() => {
  const parts = props.parts
  if (!parts) return false

  return Object.values(parts).some((value) => value !== null && value !== undefined && value !== '')
})

type Row = { label: string; value: string }

const rows = (entries: [string, string | null | undefined][]): Row[] =>
  entries
    .filter((entry): entry is [string, string] => entry[1] !== null && entry[1] !== undefined && entry[1] !== '')
    .map(([label, value]) => ({ label, value }))

const decimal = (value: number | null | undefined) =>
  value === null || value === undefined ? null : String(value).replace('.', ',')

const withUnit = (value: number | null | undefined, unit: string) => {
  const text = decimal(value)
  return text === null ? null : `${text} ${unit}`
}

const join = (...values: (string | null | undefined)[]) => values.filter(Boolean).join(' · ') || null

const groups = computed(() => {
  const parts = props.parts ?? {}

  return [
    {
      title: 'Aceite',
      rows: rows([
        ['Especificación', parts.oil_spec],
        ['Litros', withUnit(parts.oil_liters, 'l')],
      ]),
    },
    {
      title: 'Filtros',
      rows: rows([
        ['Aceite', parts.filter_oil],
        ['Aire', parts.filter_air],
        ['Habitáculo', parts.filter_cabin],
        ['Combustible', parts.filter_fuel],
      ]),
    },
    {
      title: 'Neumáticos',
      rows: rows([
        ['Delanteros', join(parts.tire_front, withUnit(parts.pressure_front, 'bar'))],
        ['Traseros', join(parts.tire_rear, withUnit(parts.pressure_rear, 'bar'))],
      ]),
    },
    {
      title: 'Batería',
      rows: rows([
        ['Capacidad', withUnit(parts.battery_ah, 'Ah')],
        ['Arranque', withUnit(parts.battery_cranking_amps, 'A')],
      ]),
    },
    {
      title: 'Escobillas',
      rows: rows([['Medida', parts.wipers]]),
    },
  ].filter((group) => group.rows.length > 0)
})

const notes = computed(() => props.parts?.notes ?? '')

const startEditing = () => {
  fillForm()
  form.clearErrors()
  editing.value = true
}

const submit = () => {
  form.put(route('vehicles.parts.update', props.vehicleId), {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      editing.value = false
    },
  })
}
</script>

<template>
  <PageCard class="parts-card">
    <template #title>
      <CardHeader class="flex flex-row items-center justify-between gap-3 pb-3">
        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
          <Wrench class="h-5 w-5" />
          Piezas y medidas
        </CardTitle>
        <Button v-if="hasData && !editing && !props.readOnly" type="button" size="sm" variant="outline" @click="startEditing">
          <Pencil class="h-4 w-4" /> Editar
        </Button>
      </CardHeader>
    </template>

    <CardContent>
      <form v-if="editing && !props.readOnly" class="space-y-6" @submit.prevent="submit">
        <div class="space-y-3">
          <h3 class="text-sm font-semibold">Aceite</h3>
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="parts-oil-spec">Especificación</Label>
              <Input id="parts-oil-spec" v-model="form.oil_spec" maxlength="120" />
              <p v-if="form.errors.oil_spec" class="text-sm text-destructive">{{ form.errors.oil_spec }}</p>
            </div>
            <div class="space-y-2">
              <Label for="parts-oil-liters">Litros</Label>
              <Input id="parts-oil-liters" v-model="form.oil_liters" inputmode="decimal" />
              <p v-if="form.errors.oil_liters" class="text-sm text-destructive">{{ form.errors.oil_liters }}</p>
            </div>
          </div>
        </div>

        <div class="space-y-3">
          <h3 class="text-sm font-semibold">Filtros</h3>
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="parts-filter-oil">Filtro de aceite</Label>
              <Input id="parts-filter-oil" v-model="form.filter_oil" maxlength="100" />
              <p v-if="form.errors.filter_oil" class="text-sm text-destructive">{{ form.errors.filter_oil }}</p>
            </div>
            <div class="space-y-2">
              <Label for="parts-filter-air">Filtro de aire</Label>
              <Input id="parts-filter-air" v-model="form.filter_air" maxlength="100" />
              <p v-if="form.errors.filter_air" class="text-sm text-destructive">{{ form.errors.filter_air }}</p>
            </div>
            <div class="space-y-2">
              <Label for="parts-filter-cabin">Filtro de habitáculo</Label>
              <Input id="parts-filter-cabin" v-model="form.filter_cabin" maxlength="100" />
              <p v-if="form.errors.filter_cabin" class="text-sm text-destructive">{{ form.errors.filter_cabin }}</p>
            </div>
            <div class="space-y-2">
              <Label for="parts-filter-fuel">Filtro de combustible</Label>
              <Input id="parts-filter-fuel" v-model="form.filter_fuel" maxlength="100" />
              <p v-if="form.errors.filter_fuel" class="text-sm text-destructive">{{ form.errors.filter_fuel }}</p>
            </div>
          </div>
        </div>

        <div class="space-y-3">
          <h3 class="text-sm font-semibold">Neumáticos</h3>
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="parts-tire-front">Medida delantera</Label>
              <Input id="parts-tire-front" v-model="form.tire_front" maxlength="80" />
              <p v-if="form.errors.tire_front" class="text-sm text-destructive">{{ form.errors.tire_front }}</p>
            </div>
            <div class="space-y-2">
              <Label for="parts-pressure-front">Presión delantera (bar)</Label>
              <Input id="parts-pressure-front" v-model="form.pressure_front" inputmode="decimal" />
              <p v-if="form.errors.pressure_front" class="text-sm text-destructive">{{ form.errors.pressure_front }}</p>
            </div>
            <div class="space-y-2">
              <Label for="parts-tire-rear">Medida trasera</Label>
              <Input id="parts-tire-rear" v-model="form.tire_rear" maxlength="80" />
              <p v-if="form.errors.tire_rear" class="text-sm text-destructive">{{ form.errors.tire_rear }}</p>
            </div>
            <div class="space-y-2">
              <Label for="parts-pressure-rear">Presión trasera (bar)</Label>
              <Input id="parts-pressure-rear" v-model="form.pressure_rear" inputmode="decimal" />
              <p v-if="form.errors.pressure_rear" class="text-sm text-destructive">{{ form.errors.pressure_rear }}</p>
            </div>
          </div>
        </div>

        <div class="space-y-3">
          <h3 class="text-sm font-semibold">Batería</h3>
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="parts-battery-ah">Capacidad (Ah)</Label>
              <Input id="parts-battery-ah" v-model="form.battery_ah" inputmode="decimal" />
              <p v-if="form.errors.battery_ah" class="text-sm text-destructive">{{ form.errors.battery_ah }}</p>
            </div>
            <div class="space-y-2">
              <Label for="parts-battery-cranking">Arranque (A)</Label>
              <Input id="parts-battery-cranking" v-model="form.battery_cranking_amps" inputmode="decimal" />
              <p v-if="form.errors.battery_cranking_amps" class="text-sm text-destructive">{{ form.errors.battery_cranking_amps }}</p>
            </div>
          </div>
        </div>

        <div class="space-y-3">
          <h3 class="text-sm font-semibold">Escobillas</h3>
          <div class="space-y-2">
            <Label for="parts-wipers">Medida</Label>
            <Input id="parts-wipers" v-model="form.wipers" maxlength="100" />
            <p v-if="form.errors.wipers" class="text-sm text-destructive">{{ form.errors.wipers }}</p>
          </div>
        </div>

        <div class="space-y-2">
          <Label for="parts-notes">Notas</Label>
          <Textarea id="parts-notes" v-model="form.notes" rows="3" maxlength="1000" />
          <p v-if="form.errors.notes" class="text-sm text-destructive">{{ form.errors.notes }}</p>
        </div>

        <div class="flex justify-end gap-2">
          <Button type="button" variant="ghost" @click="editing = false">Cancelar</Button>
          <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Guardar' }}</Button>
        </div>
      </form>

      <div v-else-if="hasData" class="space-y-5">
        <div class="grid gap-5 sm:grid-cols-2">
          <div v-for="group in groups" :key="group.title" class="space-y-1.5 text-sm">
            <h3 class="font-semibold">{{ group.title }}</h3>
            <dl class="space-y-1">
              <div v-for="row in group.rows" :key="row.label" class="flex justify-between gap-3">
                <dt class="text-muted-foreground">{{ row.label }}</dt>
                <dd class="text-right font-medium">{{ row.value }}</dd>
              </div>
            </dl>
          </div>
          <div v-if="notes" class="space-y-1.5 text-sm sm:col-span-2">
            <h3 class="font-semibold">Notas</h3>
            <p class="whitespace-pre-line">{{ notes }}</p>
          </div>
        </div>
      </div>

      <div v-else-if="props.readOnly" class="text-sm text-muted-foreground">
        El dueño todavía no ha apuntado piezas ni medidas.
      </div>

      <div v-else class="flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-prose text-sm text-muted-foreground">
          Apunta el aceite, los filtros, los neumáticos y la batería que lleva tu coche.
          Así los tendrás a mano cuando te toque cambiarlos.
        </p>
        <Button type="button" size="sm" @click="startEditing">Apuntar piezas y medidas</Button>
      </div>
    </CardContent>
  </PageCard>
</template>
