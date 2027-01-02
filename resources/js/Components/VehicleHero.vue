<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CalendarClock, Pencil, Share2 } from 'lucide-vue-next'
import BigButton from '@/Components/BigButton.vue'
import HistoryRow from '@/Components/HistoryRow.vue'
import KmGauge from '@/Components/KmGauge.vue'
import NoticeBar from '@/Components/NoticeBar.vue'
import PageHeader from '@/Components/PageHeader.vue'
import { euros, formatDate, today } from '@/lib/format'
import { fuelTypes } from '@/lib/vehicle'
import { historyLinkLabel, itvDaysLeft, itvDaysText, type OilInterval } from '@/lib/vehicleHero'

interface HistoryEntry {
  id: number
  title: string
  service_date: string
  km_at_service: number | null
  cost: string | null
  document_id: number | null
  created_by_name?: string | null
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

const emit = defineEmits<{ share: []; itv: []; history: [] }>()

const recent = computed(() => props.vehicle.maintenance_entries.slice(0, 3))
const itvDays = computed(() => itvDaysLeft(props.itvDate, today()))
const daysText = computed(() => itvDaysText(itvDays.value))
const fuelLabel = computed(() => fuelTypes[props.vehicle.fuel_type] ?? props.vehicle.fuel_type)
const hasKm = computed(() => props.vehicle.current_km !== null && props.vehicle.current_km !== undefined)
</script>

<template>
  <div class="space-y-4">
    <PageHeader>
      <template v-if="coverUrl" #photo>
        <Link
          :href="route('vehicles.photos.index', vehicle.id)"
          class="-mx-4 -mt-3 mb-4 block md:-mx-8 md:-mt-4"
          :aria-label="'Ver las fotos de ' + vehicle.brand + ' ' + vehicle.model"
        >
          <img :src="coverUrl" alt="" class="h-44 w-full object-cover sm:h-56" />
        </Link>
      </template>

      <template #title>
        <h2 class="break-words text-[30px] font-extrabold leading-tight text-night-fg">
          {{ vehicle.brand }} {{ vehicle.model }}
        </h2>
      </template>

      <template #subtitle>
        {{ vehicle.plate }} · {{ vehicle.year }} · {{ fuelLabel }}
      </template>

      <template #actions>
        <Link
          :href="route('vehicles.edit', vehicle.id)"
          class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-[10px] border border-night-muted/40 px-3 text-sm font-semibold text-night-link"
        >
          <Pencil class="h-4 w-4" />
          Editar
        </Link>
      </template>

      <div v-if="hasKm" class="mt-4">
        <KmGauge :km="vehicle.current_km" :oil="oil" />
      </div>
    </PageHeader>

    <NoticeBar v-if="itvDate" clickable @click="emit('itv')">
      <template #default>
        <span class="block text-sm font-extrabold uppercase tracking-wide">
          ITV<span v-if="itvPanel" class="ml-1 font-semibold normal-case">· {{ itvPanel.status_label }}</span>
        </span>
        <span class="mt-1 block font-semibold">
          Fecha límite: {{ formatDate(itvDate) }}
          <span v-if="itvPanel?.estimated" class="block text-xs font-medium">Orientativa</span>
        </span>
      </template>
      <template #value>
        {{ daysText }}
      </template>
    </NoticeBar>
    <NoticeBar v-else title="ITV" clickable @click="emit('itv')">
      <span class="flex items-center justify-between gap-3 underline">
        Apunta la ITV
        <CalendarClock class="h-5 w-5 shrink-0" />
      </span>
    </NoticeBar>

    <section class="rounded-[10px] border border-border bg-card p-4">
      <ul v-if="recent.length">
        <HistoryRow
          v-for="entry in recent"
          :key="entry.id"
          :title="entry.title"
          :date="entry.service_date"
          :km="entry.km_at_service"
          :invoice="Boolean(entry.document_id)"
          :amount="entry.cost ? euros(entry.cost) : null"
          :attribution="entry.created_by_name"
        />
      </ul>
      <p v-else class="text-sm text-muted-foreground">Todavía no hay trabajos apuntados.</p>

      <Link
        v-if="maintenanceTotal > 0"
        :href="route('vehicles.show', vehicle.id) + '#historial'"
        class="mt-3 inline-block text-sm font-bold text-link underline"
        @click.prevent="emit('history')"
      >
        {{ historyLinkLabel(maintenanceTotal) }}
      </Link>
    </section>

    <div class="space-y-3">
      <BigButton :href="route('maintenance.create', vehicle.id)">Apuntar un trabajo</BigButton>
      <BigButton type="button" variant="secondary" @click="emit('share')">
        <Share2 class="h-5 w-5" />
        Compartir
      </BigButton>
      <Link
        :href="route('quotes.create', { vehicle: vehicle.id })"
        class="block text-center text-sm font-bold text-link underline"
      >
        Pedir presupuesto
      </Link>
    </div>
  </div>
</template>
