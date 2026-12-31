<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CalendarClock, Pencil, Share2 } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { euros, formatDate, formatKm, today } from '@/lib/format'
import { fuelTypes } from '@/lib/vehicle'
import {
  gaugeNeedle,
  gaugeProgressPath,
  gaugeTrackPath,
  itvDaysLeft,
  itvDaysText,
  oilProgress,
  oilRemainingKm,
  type OilInterval,
} from '@/lib/vehicleHero'

interface HistoryEntry {
  id: number
  title: string
  service_date: string
  km_at_service: number | null
  cost: string | null
  document_id: number | null
}

const props = defineProps<{
  vehicle: {
    id: number
    plate: string
    brand: string
    model: string
    year: number
    fuel_type: string
    current_km: number
    maintenance_entries: HistoryEntry[]
  }
  maintenanceTotal: number
  coverUrl?: string | null
  oil: OilInterval | null
  itvDate: string | null
  itvPanel?: {
    status_label: string
    days_left: number | null
    estimated: boolean
    next_date: string | null
  } | null
}>()

const emit = defineEmits<{ share: []; alerts: []; itv: [] }>()

const recent = computed(() => props.vehicle.maintenance_entries.slice(0, 3))

const itvDays = computed(() => itvDaysLeft(props.itvDate, today()))
const daysText = computed(() => itvDaysText(itvDays.value))

const trackPath = gaugeTrackPath()
const progress = computed(() => oilProgress(props.vehicle.current_km, props.oil))
const progressPath = computed(() => gaugeProgressPath(progress.value))
const needle = computed(() => gaugeNeedle(progress.value))

const oilText = computed(() => {
  const remaining = oilRemainingKm(props.vehicle.current_km, props.oil)
  if (remaining === null) return null
  if (remaining > 0) return `Aceite en ${formatKm(remaining)}`
  if (remaining === 0) return 'Aceite: toca cambiarlo'
  return `Aceite vencido hace ${formatKm(Math.abs(remaining))}`
})

const kmLabel = computed(() => props.vehicle.current_km.toLocaleString('es-ES'))
const fuelLabel = computed(() => fuelTypes[props.vehicle.fuel_type] ?? props.vehicle.fuel_type)
const ariaLabel = computed(() => {
  const parts = [`Kilómetros: ${formatKm(props.vehicle.current_km)}`]
  if (oilText.value) parts.push(oilText.value)
  return parts.join('. ')
})
</script>

<template>
  <div class="space-y-4 font-overpass lg:hidden">
    <section class="overflow-hidden rounded-b-[22px] bg-car-night px-5 pb-6 pt-5 text-car-night-fg">
      <Link
        v-if="coverUrl"
        :href="route('vehicles.photos.index', vehicle.id)"
        class="-mx-5 -mt-5 mb-4 block"
        :aria-label="'Ver las fotos de ' + vehicle.brand + ' ' + vehicle.model"
      >
        <img :src="coverUrl" alt="" class="h-48 w-full object-cover" />
      </Link>

      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <h2 class="break-words text-[30px] font-extrabold leading-tight">{{ vehicle.brand }} {{ vehicle.model }}</h2>
          <p class="mt-1 text-sm font-medium text-car-night-muted">
            {{ vehicle.plate }} · {{ vehicle.year }} · {{ fuelLabel }}
          </p>
        </div>
        <Link
          :href="route('vehicles.edit', vehicle.id)"
          class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-lg border border-car-night-muted/40 px-3 text-sm font-semibold text-car-night-fg"
        >
          <Pencil class="h-4 w-4" />
          Editar
        </Link>
      </div>

      <div class="mt-4" role="img" :aria-label="ariaLabel">
        <div class="relative mx-auto w-full max-w-[300px]">
          <svg viewBox="0 0 280 192" class="block h-auto w-full" aria-hidden="true">
            <path
              :d="trackPath"
              fill="none"
              class="stroke-car-track"
              stroke-width="18"
              stroke-linecap="round"
            />
            <path
              v-if="progressPath"
              :d="progressPath"
              fill="none"
              class="stroke-car-progress"
              stroke-width="18"
              stroke-linecap="round"
            />
            <line
              v-if="needle"
              :x1="needle.from.x"
              :y1="needle.from.y"
              :x2="needle.to.x"
              :y2="needle.to.y"
              class="stroke-car-needle"
              stroke-width="6"
              stroke-linecap="round"
            />
          </svg>
          <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center pb-3" aria-hidden="true">
            <span class="text-sm text-car-night-muted">Kilómetros</span>
            <span class="text-[44px] font-extrabold leading-none tabular-nums">{{ kmLabel }}</span>
            <span v-if="oilText" class="mt-1 text-sm text-car-night-muted">{{ oilText }}</span>
          </div>
        </div>
      </div>
    </section>

    <section v-if="itvDate" class="rounded-2xl bg-car-itv px-4 py-3 text-car-itv-fg">
      <button type="button" class="w-full text-left" @click="emit('itv')">
        <p class="text-sm font-extrabold uppercase tracking-wide">
          ITV
          <span v-if="itvPanel" class="ml-1 font-semibold normal-case">· {{ itvPanel.status_label }}</span>
        </p>
        <div class="mt-1 flex items-end justify-between gap-3">
          <p class="text-sm font-semibold">
            Fecha límite: {{ formatDate(itvDate) }}
            <span v-if="itvPanel?.estimated" class="block text-xs font-medium">Orientativa</span>
          </p>
          <p class="text-2xl font-extrabold leading-none">{{ daysText }}</p>
        </div>
      </button>
    </section>
    <section v-else class="rounded-2xl bg-car-itv px-4 py-3 text-car-itv-fg">
      <p class="text-sm font-extrabold uppercase tracking-wide">ITV</p>
      <button
        type="button"
        class="mt-1 flex w-full items-center justify-between gap-3 text-left text-base font-bold underline"
        @click="emit('itv')"
      >
        Apunta la ITV
        <CalendarClock class="h-5 w-5 shrink-0" />
      </button>
    </section>

    <section class="rounded-2xl border border-border bg-card p-4">
      <ul v-if="recent.length">
        <li
          v-for="entry in recent"
          :key="entry.id"
          class="flex items-start justify-between gap-3 border-t border-car-rule/40 py-3 first:border-t-2 first:border-car-rule first:pt-0"
        >
          <div class="min-w-0">
            <p class="font-bold">{{ entry.title }}</p>
            <p v-if="entry.km_at_service !== null" class="text-sm font-semibold text-car-link">
              km {{ entry.km_at_service.toLocaleString('es-ES') }}
            </p>
            <p class="text-sm text-muted-foreground">
              {{ formatDate(entry.service_date) }}<span v-if="entry.document_id"> · con factura</span>
            </p>
          </div>
          <p v-if="entry.cost" class="shrink-0 text-sm font-semibold tabular-nums">{{ euros(entry.cost) }}</p>
        </li>
      </ul>
      <p v-else class="text-sm text-muted-foreground">Todavía no hay trabajos apuntados.</p>

      <Link
        v-if="maintenanceTotal > 0"
        :href="route('maintenance.vehicle.index', vehicle.id)"
        class="mt-3 inline-block text-sm font-bold text-car-link underline"
      >
        Ver los {{ maintenanceTotal }} trabajos
      </Link>
    </section>

    <div class="space-y-3">
      <Button as-child size="lg" class="h-14 w-full rounded-xl bg-car-action text-white hover:bg-car-action/90">
        <Link :href="route('maintenance.create', vehicle.id)">Apuntar un trabajo</Link>
      </Button>
      <Button type="button" size="lg" variant="outline" class="h-14 w-full rounded-xl" @click="emit('share')">
        <Share2 class="h-4 w-4" />
        Compartir
      </Button>
      <Link
        :href="route('quotes.create', { vehicle: vehicle.id })"
        class="block text-center text-sm font-bold text-car-link underline"
      >
        Pedir presupuesto
      </Link>
    </div>
  </div>
</template>
