<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { maintenanceTypes } from '@/lib/maintenance'

const props = defineProps<{
  vehicles: {
    id: number
    brand: string
    model: string
    year: number
    plate: string
    fuel_type: string | null
    km: number
    engine_cc: number | null
    power_hp: number | null
  }[]
  workshops: { id: number; name: string; city: string | null }[]
  defaults: { vehicle_id: number | null; workshop_id: number | null }
}>()

const form = useForm({
  workshop_id: props.defaults.workshop_id === null ? '' : String(props.defaults.workshop_id),
  vehicle_id: props.defaults.vehicle_id === null ? '' : String(props.defaults.vehicle_id),
  work_type: '',
  message: '',
  share_plate: false,
  share_vin: false,
})

const canSend = computed(() => props.vehicles.length > 0 && props.workshops.length > 0)

const submit = () =>
  form
    .transform((data) => ({
      ...data,
      workshop_id: data.workshop_id === '' ? null : Number(data.workshop_id),
      vehicle_id: data.vehicle_id === '' ? null : Number(data.vehicle_id),
    }))
    .post(route('quotes.store'))
</script>

<template>
  <Head title="Pedir presupuesto" />

  <WebLayout>
    <template #header>Pedir presupuesto</template>

    <div class="mx-auto max-w-2xl space-y-6">
      <PageCard title="Pide presupuesto a un taller">
        <div v-if="!props.vehicles.length" class="space-y-3 text-sm text-muted-foreground">
          <p>Necesitas tener un coche en tu garaje para pedir presupuesto.</p>
          <Button as-child size="sm"><Link :href="route('vehicles.create')">Añadir un coche</Link></Button>
        </div>
        <div v-else-if="!props.workshops.length" class="space-y-3 text-sm text-muted-foreground">
          <p>Todavía no hay talleres disponibles para pedir presupuesto.</p>
          <p>
            Puedes consultar los talleres del directorio en
            <Link :href="route('workshops.public')" class="text-primary underline">Talleres</Link>.
          </p>
        </div>
        <form v-else class="space-y-5" @submit.prevent="submit">
          <div class="space-y-1">
            <Label for="workshop_id">Taller</Label>
            <select
              id="workshop_id"
              v-model="form.workshop_id"
              required
              class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
            >
              <option value="" disabled>Elige un taller</option>
              <option v-for="workshop in props.workshops" :key="workshop.id" :value="String(workshop.id)">
                {{ workshop.name }}{{ workshop.city ? ` · ${workshop.city}` : '' }}
              </option>
            </select>
            <p class="text-sm text-muted-foreground">
              Solo aparecen los talleres que aceptan presupuestos en línea; puedes ver todos en
              <Link :href="route('workshops.public')" class="text-primary underline">Talleres</Link>.
            </p>
            <p v-if="form.errors.workshop_id" class="text-sm text-destructive">{{ form.errors.workshop_id }}</p>
          </div>

          <div class="space-y-1">
            <Label for="vehicle_id">Coche</Label>
            <select
              id="vehicle_id"
              v-model="form.vehicle_id"
              required
              class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
            >
              <option value="" disabled>Elige un coche</option>
              <option v-for="vehicle in props.vehicles" :key="vehicle.id" :value="String(vehicle.id)">
                {{ vehicle.brand }} {{ vehicle.model }} ({{ vehicle.year }}) · {{ vehicle.plate }}
              </option>
            </select>
            <p v-if="form.errors.vehicle_id" class="text-sm text-destructive">{{ form.errors.vehicle_id }}</p>
          </div>

          <div class="space-y-1">
            <Label for="work_type">Trabajo</Label>
            <select
              id="work_type"
              v-model="form.work_type"
              required
              class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
            >
              <option value="" disabled>Elige el trabajo</option>
              <option v-for="(label, value) in maintenanceTypes" :key="value" :value="value">{{ label }}</option>
            </select>
            <p v-if="form.errors.work_type" class="text-sm text-destructive">{{ form.errors.work_type }}</p>
          </div>

          <div class="space-y-1">
            <Label for="message">Cuéntale al taller qué necesitas</Label>
            <Textarea id="message" v-model="form.message" rows="4" maxlength="2000" required />
            <p v-if="form.errors.message" class="text-sm text-destructive">{{ form.errors.message }}</p>
          </div>

          <fieldset class="space-y-3 rounded-lg border border-border p-4">
            <legend class="px-1 text-sm font-medium">Qué compartes con el taller</legend>
            <p class="text-sm text-muted-foreground">
              Siempre se comparten la marca, el modelo, el año, el motor y los kilómetros.
            </p>
            <label class="flex items-start gap-2 text-sm">
              <input v-model="form.share_plate" type="checkbox" class="mt-0.5 size-4 accent-primary" />
              <span>Compartir mi matrícula</span>
            </label>
            <label class="flex items-start gap-2 text-sm">
              <input v-model="form.share_vin" type="checkbox" class="mt-0.5 size-4 accent-primary" />
              <span>Compartir el bastidor (VIN)</span>
            </label>
          </fieldset>

          <Button type="submit" :disabled="form.processing || !canSend">Pedir presupuesto</Button>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
