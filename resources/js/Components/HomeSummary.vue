<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Car, Check, ChevronRight, Plus } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import BigButton from '@/Components/BigButton.vue'
import KmGauge from '@/Components/KmGauge.vue'
import PageHeader from '@/Components/PageHeader.vue'
import PlateBadge from '@/Components/PlateBadge.vue'
import { formatKm, today } from '@/lib/format'

const props = defineProps<{
  vehicles: { id: number; plate: string; brand: string; model: string; year: number; current_km: number; photo: string | null; km_stale: boolean; oil: { lastKm: number; nextKm: number } | null }[]
  due: { id: number; vehicle_id: number; title: string; body: string; overdue: boolean }[]
  firstSteps: { done: Record<'vehicle' | 'maintenance' | 'share', boolean>; vehicle_id: number | null } | null
}>()

const vehicleUrl = (id: number, tab = '') => route('vehicles.show', id) + tab

const primary = computed(() => props.vehicles[0] ?? null)
const others = computed(() => props.vehicles.slice(1))

const steps = computed(() => {
  if (!props.firstSteps) return []
  const { done, vehicle_id: id } = props.firstSteps
  return [
    { key: 'vehicle', action: 'Añadir', title: 'Añade tu coche', text: 'Seis datos y listo. El resto, cuando quieras.', done: done.vehicle, url: route('vehicles.create') },
    { key: 'maintenance', action: 'Apuntar', title: 'Apunta tu primer trabajo', text: 'Un cambio de aceite, por ejemplo, con la foto de la factura.', done: done.maintenance, url: id && route('maintenance.create', id) },
    { key: 'share', action: 'Ver', title: 'Comparte el historial', text: 'Mira lo que vería un comprador con un enlace, sin tus datos.', done: done.share, url: id && route('vehicles.show', id) + '#compartir' },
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
  <div class="space-y-6">
    <section v-if="firstSteps" aria-labelledby="first-steps">
      <h2 id="first-steps" class="mb-3 text-xl font-bold">Para empezar</h2>
      <ol class="divide-y divide-rule-soft rounded-[10px] border border-border bg-card px-5">
        <li v-for="(step, index) in steps" :key="step.key" class="flex items-center gap-4 py-4">
          <span
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-border text-sm font-semibold"
            :class="{ 'border-primary bg-primary text-primary-foreground': step.done }"
          >
            <Check v-if="step.done" class="h-4 w-4" aria-label="Hecho" />
            <template v-else>{{ index + 1 }}</template>
          </span>
          <div class="min-w-0 flex-1">
            <p class="font-bold" :class="{ 'text-muted-foreground': step.done }">{{ step.title }}</p>
            <p v-if="!step.done" class="text-sm text-muted-foreground">{{ step.text }}</p>
          </div>
          <Button v-if="!step.done && step.url" as-child size="sm" :variant="step.key === next ? 'default' : 'outline'">
            <Link :href="step.url">{{ step.action }}</Link>
          </Button>
        </li>
      </ol>
    </section>

    <template v-if="primary">
      <PageHeader>
        <template v-if="primary.photo" #photo>
          <img :src="primary.photo" alt="" class="h-44 w-full object-cover sm:h-56" />
        </template>
        <template #title>
          <h2 class="break-words text-[30px] font-extrabold leading-tight text-night-fg">
            {{ primary.brand }} {{ primary.model }}
          </h2>
        </template>
        <template #subtitle>
          <PlateBadge :plate="primary.plate" />
        </template>
        <template #actions>
          <Link
            :href="vehicleUrl(primary.id)"
            class="inline-flex min-h-11 items-center gap-1 px-2 text-sm font-semibold text-night-link underline"
          >
            Ver ficha
          </Link>
        </template>

        <div class="mt-4">
          <KmGauge :km="primary.current_km" :oil="primary.oil" />
        </div>
      </PageHeader>

      <form
        v-if="primary.km_stale || editingKm === primary.id"
        class="flex flex-wrap items-end gap-2 rounded-[10px] border border-border bg-card p-4"
        @submit.prevent="saveKm(primary.id)"
      >
        <label class="min-w-0 flex-1 space-y-1 text-sm">
          <span>¿Cuántos km tiene ahora?</span>
          <Input
            v-model="km[primary.id]"
            type="number"
            inputmode="numeric"
            :min="primary.current_km"
            :placeholder="String(primary.current_km)"
            required
          />
        </label>
        <Button type="submit" variant="outline" class="min-h-11">Guardar</Button>
      </form>
      <button
        v-else
        type="button"
        class="min-h-11 text-sm font-semibold text-link underline"
        @click="editingKm = primary.id"
      >
        Actualizar kilómetros
      </button>
      <p v-if="kmError?.id === primary.id" class="text-sm text-destructive">{{ kmError.text }}</p>

      <section aria-labelledby="due">
        <h2 id="due" class="mb-3 text-xl font-bold">Lo que toca ahora</h2>
        <p v-if="!due.length" class="text-muted-foreground">Nada por ahora.</p>
        <ul v-else class="rounded-[10px] border border-border bg-card px-4">
          <li v-for="item in due" :key="item.id">
            <Link :href="vehicleUrl(item.vehicle_id, '#avisos')" class="flex min-h-11 items-start gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-3">
              <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" :class="item.overdue ? 'bg-destructive' : 'bg-warning'" />
              <span class="min-w-0 flex-1">
                <span class="block text-[17px] font-bold leading-snug" :class="item.overdue ? 'text-destructive' : 'text-foreground'">{{ item.title }}</span>
                <span class="block text-[15px] text-muted-foreground">{{ item.body }}</span>
              </span>
            </Link>
          </li>
        </ul>
      </section>

      <BigButton :href="route('maintenance.create', primary.id)">Apuntar un trabajo</BigButton>
    </template>

    <section v-if="others.length" aria-labelledby="other-cars">
      <div class="mb-3 flex items-center justify-between gap-3">
        <h2 id="other-cars" class="text-xl font-bold">Tus otros coches</h2>
        <Button as-child size="sm" variant="outline" class="min-h-11">
          <Link :href="route('vehicles.create')"><Plus class="h-4 w-4" /> Añadir</Link>
        </Button>
      </div>
      <ul class="divide-y divide-rule-soft rounded-[10px] border border-border bg-card px-4">
        <li v-for="vehicle in others" :key="vehicle.id" class="py-3">
          <Link :href="vehicleUrl(vehicle.id)" class="flex min-h-11 items-center gap-3">
            <img v-if="vehicle.photo" :src="vehicle.photo" alt="" width="44" height="44" loading="lazy" class="h-11 w-11 shrink-0 rounded-[10px] object-cover" />
            <span v-else class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[10px] bg-muted">
              <Car class="h-5 w-5 text-muted-foreground" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-[17px] font-bold">{{ vehicle.brand }} {{ vehicle.model }}</span>
              <span class="block text-[15px] text-muted-foreground">
                {{ vehicle.plate }} · <span class="font-bold text-link">{{ formatKm(vehicle.current_km) }}</span>
              </span>
            </span>
            <ChevronRight class="h-5 w-5 shrink-0 text-muted-foreground" />
          </Link>
          <form v-if="vehicle.km_stale || editingKm === vehicle.id" class="mt-2 flex items-end gap-2" @submit.prevent="saveKm(vehicle.id)">
            <label class="min-w-0 flex-1 space-y-1 text-sm">
              <span>¿Cuántos km tiene ahora?</span>
              <Input v-model="km[vehicle.id]" type="number" inputmode="numeric" :min="vehicle.current_km" :placeholder="String(vehicle.current_km)" required />
            </label>
            <Button type="submit" variant="outline" class="min-h-11">Guardar</Button>
          </form>
          <button v-else type="button" class="mt-1 min-h-11 text-sm font-semibold text-link underline" @click="editingKm = vehicle.id">
            Actualizar kilómetros
          </button>
          <p v-if="kmError?.id === vehicle.id" class="text-sm text-destructive">{{ kmError.text }}</p>
        </li>
      </ul>
    </section>
  </div>
</template>
