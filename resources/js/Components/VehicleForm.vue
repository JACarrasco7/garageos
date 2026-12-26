<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { Camera } from 'lucide-vue-next'
import BrandModelFields from '@/Components/BrandModelFields.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { fuelTypes } from '@/lib/vehicle'

type Fields = Record<string, string | number | null | undefined>

const props = defineProps<{
  garages: { id: number; name: string }[]
  vehicle?: Fields & { id: number; specs?: Fields | null }
  cancelUrl: string
}>()

const text = (value: string | number | null | undefined) => (value === null || value === undefined ? '' : String(value))
// La base de datos devuelve la fecha con hora; el campo solo quiere el día.
const day = (value: string | number | null | undefined) => text(value).slice(0, 10)
const car = props.vehicle
const specs = car?.specs

const form = useForm({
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
  engine_cc: text(specs?.engine_cc),
  power_hp: text(specs?.power_hp),
  torque_nm: text(specs?.torque_nm),
  transmission: text(specs?.transmission),
  drive: text(specs?.drive),
  doors: text(specs?.doors),
  seats: text(specs?.seats),
  photo: null as File | null,
})
type Field = keyof ReturnType<typeof form.data>

const ecoLabels = { Zero: 'Cero', ECO: 'ECO', C: 'C', B: 'B' }
const transmissions = { manual: 'Manual', automatico: 'Automático', cvt: 'CVT' }
const drives = { fwd: 'Delantera', rwd: 'Trasera', '4wd': '4x4', awd: 'Total' }

const error = (field: string) => {
  const errors = form.errors as Record<string, string | undefined>
  return errors[field] ?? errors[`specs.${field}`]
}
const basics: string[] = ['garage_id', 'plate', 'brand', 'model', 'year', 'fuel_type', 'current_km']
const showMore = ref(Boolean(car))
const hiddenError = computed(() => Object.keys(form.errors).some((field) => !basics.includes(field)))

const details: { title: string; fields: { name: Field; label: string; type?: string; options?: Record<string, string>; step?: string; hint?: string }[] }[] = [
  {
    title: 'Papeles',
    fields: [
      { name: 'registration_date', label: 'Primera matriculación', type: 'date', hint: 'Con ella te proponemos la fecha de la ITV.' },
      { name: 'eco_label', label: 'Etiqueta ambiental', options: ecoLabels },
      { name: 'vin', label: 'Bastidor' },
      { name: 'color', label: 'Color' },
      { name: 'purchase_date', label: 'Fecha de compra', type: 'date' },
      { name: 'purchase_price', label: 'Precio de compra (€)', type: 'number', step: '0.01', hint: 'Solo lo ves tú.' },
    ],
  },
  {
    title: 'Ficha técnica',
    fields: [
      { name: 'commercial_name', label: 'Versión o acabado' },
      { name: 'generation', label: 'Generación' },
      { name: 'power_hp', label: 'Potencia (CV)', type: 'number' },
      { name: 'engine_cc', label: 'Cilindrada (cc)', type: 'number' },
      { name: 'torque_nm', label: 'Par (Nm)', type: 'number' },
      { name: 'transmission', label: 'Cambio', options: transmissions },
      { name: 'drive', label: 'Tracción', options: drives },
      { name: 'doors', label: 'Puertas', type: 'number' },
      { name: 'seats', label: 'Asientos', type: 'number' },
      { name: 'emissions_co2', label: 'CO₂ (g/km)', type: 'number' },
      { name: 'official_consumption', label: 'Consumo oficial (l/100 km)', type: 'number', step: '0.1' },
    ],
  },
]

const selectClass = 'h-10 w-full rounded-md border border-input bg-background px-3 text-sm'
const preview = ref<string | null>(null)
const pickPhoto = (event: Event) => {
  form.photo = (event.target as HTMLInputElement).files?.[0] ?? null
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = form.photo ? URL.createObjectURL(form.photo) : null
}

const submit = () => {
  const options = { onError: () => (showMore.value = showMore.value || hiddenError.value) }
  if (car) form.put(route('vehicles.update', car.id), options)
  else form.post(route('vehicles.store'), options)
}
</script>

<template>
  <form class="space-y-6" @submit.prevent="submit">
    <div v-if="garages.length > 1" class="space-y-2">
      <Label for="garage_id">Garaje</Label>
      <select id="garage_id" v-model="form.garage_id" :class="selectClass">
        <option v-for="garage in garages" :key="garage.id" :value="garage.id">{{ garage.name }}</option>
      </select>
      <p v-if="error('garage_id')" class="text-sm text-destructive">{{ error('garage_id') }}</p>
    </div>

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

    <BrandModelFields v-model:brand="form.brand" v-model:model="form.model" :errors="form.errors" />

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
      <div class="space-y-2">
        <Label for="year">Año</Label>
        <Input id="year" v-model="form.year" type="number" inputmode="numeric" min="1900" :max="new Date().getFullYear() + 1" required />
        <p v-if="error('year')" class="text-sm text-destructive">{{ error('year') }}</p>
      </div>
      <div class="space-y-2">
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
      <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-input p-4 text-sm font-medium focus-within:border-primary hover:border-primary">
        <img v-if="preview" :src="preview" alt="" class="max-h-48 rounded-lg object-cover" />
        <Camera v-else class="h-6 w-6 text-muted-foreground" />
        <span>{{ preview ? 'Cambiar la foto' : 'Hacer o elegir una foto del coche (opcional)' }}</span>
        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickPhoto" />
      </label>
      <p v-if="error('photo')" class="text-sm text-destructive">{{ error('photo') }}</p>
    </div>

    <Button v-if="!showMore" type="button" variant="outline" @click="showMore = true">Añadir más datos</Button>
    <template v-else>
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
  </form>
</template>
