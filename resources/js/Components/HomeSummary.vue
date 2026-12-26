<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Car, Check, Plus } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import PlateBadge from '@/Components/PlateBadge.vue'
import { formatKm, today } from '@/lib/format'

const props = defineProps<{
  vehicles: { id: number; plate: string; brand: string; model: string; year: number; current_km: number; photo: string | null; km_stale: boolean }[]
  due: { id: number; vehicle_id: number; title: string; body: string; overdue: boolean }[]
  firstSteps: { done: Record<'vehicle' | 'maintenance' | 'alert' | 'share', boolean>; vehicle_id: number | null } | null
}>()

const vehicleUrl = (id: number, tab = '') => route('vehicles.show', id) + tab

const steps = computed(() => {
  if (!props.firstSteps) return []
  const { done, vehicle_id: id } = props.firstSteps
  return [
    { key: 'vehicle', action: 'Añadir', title: 'Añade tu coche', text: 'Seis datos y listo. El resto, cuando quieras.', done: done.vehicle, url: route('vehicles.create') },
    { key: 'maintenance', action: 'Apuntar', title: 'Apunta el último trabajo', text: 'Un cambio de aceite, por ejemplo, con la foto de la factura.', done: done.maintenance, url: id && route('maintenance.create', id) },
    { key: 'alert', action: 'Poner', title: 'Pon la fecha de la ITV o del seguro', text: 'Te avisamos un mes antes.', done: done.alert, url: id && vehicleUrl(id, '#alerts') },
    { key: 'share', action: 'Ver', title: 'Mira lo que vería un comprador', text: 'Un enlace con el historial, sin tus datos.', done: done.share, url: id && route('vehicles.show', id) + '#share' },
  ]
})
const next = computed(() => steps.value.find((step) => !step.done)?.key)

const editingKm = ref<number | null>(null)
const km = reactive<Record<number, string>>({})
const kmError = ref<{ id: number; text: string } | null>(null)
const saveKm = (id: number) => {
  if (km[id]) router.post(route('vehicles.km.store', id), { km: km[id], recorded_at: today() }, {
    preserveScroll: true,
    preserveState: true,
    onError: (errors) => (kmError.value = { id, text: errors.km }),
    onSuccess: () => {
      kmError.value = null
      editingKm.value = null
      delete km[id]
    },
  })
}
</script>

<template>
  <div class="space-y-8">
    <section v-if="firstSteps" aria-labelledby="first-steps">
      <h2 id="first-steps" class="mb-3 text-xl font-semibold">Para empezar</h2>
      <ol class="divide-y divide-border rounded-xl border border-border bg-card px-5">
        <li v-for="(step, index) in steps" :key="step.key" class="flex items-center gap-4 py-4">
          <span
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-border text-sm font-semibold"
            :class="{ 'border-primary bg-primary text-primary-foreground': step.done }"
          >
            <Check v-if="step.done" class="h-4 w-4" aria-label="Hecho" />
            <template v-else>{{ index + 1 }}</template>
          </span>
          <div class="min-w-0 flex-1">
            <p class="font-medium" :class="{ 'text-muted-foreground': step.done }">{{ step.title }}</p>
            <p v-if="!step.done" class="text-sm text-muted-foreground">{{ step.text }}</p>
          </div>
          <Button v-if="!step.done && step.url" as-child size="sm" :variant="step.key === next ? 'default' : 'outline'">
            <Link :href="step.url">{{ step.action }}</Link>
          </Button>
        </li>
      </ol>
    </section>

    <section v-if="vehicles.length" aria-labelledby="due">
      <h2 id="due" class="mb-3 text-xl font-semibold">Lo que toca</h2>
      <p v-if="!due.length" class="text-muted-foreground">Nada por ahora.</p>
      <ul v-else class="divide-y divide-border rounded-xl border border-border bg-card px-5">
        <li v-for="item in due" :key="item.id">
          <Link :href="vehicleUrl(item.vehicle_id, '#alerts')" class="flex gap-3 py-4">
            <span class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full" :class="item.overdue ? 'bg-destructive' : 'bg-warning'" />
            <span>
              <span class="block font-medium">{{ item.title }}</span>
              <span class="block text-sm" :class="item.overdue ? 'font-medium text-destructive' : 'text-muted-foreground'">{{ item.body }}</span>
            </span>
          </Link>
        </li>
      </ul>
    </section>

    <section v-if="vehicles.length" aria-labelledby="cars">
      <div class="mb-3 flex items-center justify-between gap-3">
        <h2 id="cars" class="text-xl font-semibold">Tus coches</h2>
        <Button as-child size="sm" variant="outline">
          <Link :href="route('vehicles.create')"><Plus class="h-4 w-4" /> Añadir</Link>
        </Button>
      </div>
      <ul class="grid gap-4 md:grid-cols-2">
        <li v-for="vehicle in vehicles" :key="vehicle.id" class="space-y-4 rounded-xl border border-border bg-card p-5">
          <Link :href="vehicleUrl(vehicle.id)" class="flex items-center gap-4">
            <img v-if="vehicle.photo" :src="vehicle.photo" alt="" class="h-16 w-16 shrink-0 rounded-lg object-cover" />
            <span v-else class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-muted"><Car class="h-7 w-7 text-muted-foreground" /></span>
            <span class="min-w-0">
              <span class="block truncate text-lg font-semibold">{{ vehicle.brand }} {{ vehicle.model }}</span>
              <span class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                <PlateBadge :plate="vehicle.plate" />
                <span class="tabular-nums text-muted-foreground">{{ formatKm(vehicle.current_km) }}</span>
              </span>
            </span>
          </Link>
          <form v-if="vehicle.km_stale || editingKm === vehicle.id" class="flex items-end gap-2" @submit.prevent="saveKm(vehicle.id)">
            <label class="min-w-0 flex-1 space-y-1 text-sm">
              <span>¿Cuántos km tiene ahora?</span>
              <Input v-model="km[vehicle.id]" type="number" inputmode="numeric" :min="vehicle.current_km" :placeholder="String(vehicle.current_km)" required />
            </label>
            <Button type="submit" variant="outline">Guardar</Button>
          </form>
          <button v-else type="button" class="text-sm font-medium text-primary underline" @click="editingKm = vehicle.id">Actualizar kilómetros</button>
          <p v-if="kmError?.id === vehicle.id" class="text-sm text-destructive">{{ kmError.text }}</p>
          <Button as-child size="sm" class="w-full"><Link :href="route('maintenance.create', vehicle.id)">Apuntar un trabajo</Link></Button>
        </li>
      </ul>
    </section>
  </div>
</template>
