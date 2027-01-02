<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { BadgeCheck, FileText } from 'lucide-vue-next'
import HistoryRow from '@/Components/HistoryRow.vue'
import JobPhotos from '@/Components/JobPhotos.vue'
import KmChart from '@/Components/KmChart.vue'
import KmGauge from '@/Components/KmGauge.vue'
import NoticeBar from '@/Components/NoticeBar.vue'
import PageHeader from '@/Components/PageHeader.vue'
import PlateBadge from '@/Components/PlateBadge.vue'
import { Badge } from '@/Components/ui/badge'
import { euros, formatDate, formatKm, formatNumber } from '@/lib/format'
import { maintenanceTypes } from '@/lib/maintenance'
import { fuelTypes } from '@/lib/vehicle'

interface PublicVehicle {
  plate: string
  vin?: string | null
  brand: string
  model: string
  year: number
  fuel_type: string
  current_km?: number
  engine_cc: number | null
  power_hp: number | null
  itv_expiry: string | null
}

interface PublicEntry {
  id: number
  type: string
  title: string
  description: string | null
  service_date: string
  km_at_service?: number | null
  confirmed_by: string | null
  has_invoice: boolean
  cost?: string | null
  photos: string[]
  invoice_url: string | null
}

const props = defineProps<{
  vehicle: PublicVehicle
  photos: { url: string; caption: string | null }[]
  historyShared: boolean
  entries: PublicEntry[]
  summary: {
    entries: number
    with_invoice: number
    confirmed: number
    first_date: string | null
    last_date: string | null
    km_readings: number
    km_consistent: boolean
  } | null
  kmReadings: { date: string; km: number; consistent: boolean }[]
  kmPerYear: number | null
  itv?: {
    status: string
    status_label: string
    last_date: string | null
    last_result_label: string | null
    next_date: string | null
    estimated: boolean
    days_left: number | null
    second_visit_deadline?: string | null
  } | null
  issues?: { id: number; title: string; description: string | null; reported_date: string; km: number }[]
  alerts?: { id: number; stage: 'proxima' | 'vencida'; message: string }[]
  documents?: { id: number; type: string; title: string | null; document_date: string | null; expiry_date: string | null; url: string; amount?: string | null }[]
  expenses?: { id: number; category: string; amount: string; spent_at: string; km: number | null; litres: string | null }[]
}>()

const hasKm = computed(() => props.vehicle.current_km !== undefined && props.vehicle.current_km !== null)
const kmValue = computed(() => props.vehicle.current_km ?? 0)
const itvDays = computed(() => (props.itv?.days_left !== null && props.itv?.days_left !== undefined ? Math.abs(props.itv.days_left) : null))
const fuelLabel = computed(() => fuelTypes[props.vehicle.fuel_type] ?? props.vehicle.fuel_type)
const sectionClass = 'rounded-[10px] border border-border bg-card p-4'
</script>

<template>
  <Head :title="`${vehicle.brand} ${vehicle.model}`">
    <meta name="robots" content="noindex" />
  </Head>

  <div class="min-h-screen bg-background">
    <div class="mx-auto w-full max-w-3xl">
      <PageHeader>
        <template #title>
          <h1 class="min-w-0 break-words text-[30px] font-extrabold leading-tight text-night-fg">{{ vehicle.brand }} {{ vehicle.model }}</h1>
        </template>
        <template #subtitle>
          <span class="flex flex-wrap items-center gap-2">
            <PlateBadge :plate="vehicle.plate" />
            <span>{{ vehicle.year }} · {{ fuelLabel }}</span>
          </span>
        </template>
        <div v-if="hasKm" class="mt-4">
          <KmGauge :km="kmValue" />
        </div>
      </PageHeader>

      <div class="space-y-4 px-4 py-4">
        <div v-if="photos.length" class="flex snap-x gap-3 overflow-x-auto pb-2">
          <img
            v-for="(photo, index) in photos"
            :key="photo.url"
            :src="photo.url"
            :alt="photo.caption || `${vehicle.brand} ${vehicle.model}, foto ${index + 1}`"
            width="640"
            height="256"
            :loading="index ? 'lazy' : 'eager'"
            class="h-56 w-[85%] max-w-sm shrink-0 snap-start rounded-[10px] object-cover"
          />
        </div>

        <NoticeBar v-if="itv" title="ITV">
          {{ itv.status_label }}
          <template v-if="itv.next_date"> · hasta el {{ formatDate(itv.next_date) }}</template>
          <template v-if="itvDays !== null" #value>
            {{ itvDays }}<span class="ml-1 text-sm font-bold">{{ itvDays === 1 ? 'día' : 'días' }}</span>
          </template>
        </NoticeBar>

        <p v-if="itv && (itv.last_date || itv.second_visit_deadline)" class="text-sm text-muted-foreground">
          <template v-if="itv.last_date">
            Última: {{ formatDate(itv.last_date) }}<template v-if="itv.last_result_label"> · {{ itv.last_result_label }}</template>
          </template>
          <template v-if="itv.second_visit_deadline">
            <span class="block font-medium text-destructive">Segunda visita hasta el {{ formatDate(itv.second_visit_deadline) }}</span>
          </template>
        </p>

        <section :class="sectionClass">
          <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
              <dt class="text-muted-foreground">Matrícula</dt>
              <dd><PlateBadge :plate="vehicle.plate" /></dd>
            </div>
            <div v-if="vehicle.vin">
              <dt class="text-muted-foreground">Bastidor</dt>
              <dd class="break-all font-medium">{{ vehicle.vin }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Año</dt>
              <dd class="font-medium">{{ vehicle.year }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Combustible</dt>
              <dd class="font-medium">{{ fuelLabel }}</dd>
            </div>
            <div v-if="vehicle.engine_cc">
              <dt class="text-muted-foreground">Cilindrada</dt>
              <dd class="font-medium">{{ formatNumber(vehicle.engine_cc) }} cc</dd>
            </div>
            <div v-if="vehicle.power_hp">
              <dt class="text-muted-foreground">Potencia</dt>
              <dd class="font-medium">{{ formatNumber(vehicle.power_hp) }} CV</dd>
            </div>
            <div v-if="itv?.next_date || vehicle.itv_expiry">
              <dt class="text-muted-foreground">ITV hasta</dt>
              <dd class="flex flex-wrap items-center gap-2 font-medium">
                {{ formatDate((itv?.next_date ?? vehicle.itv_expiry)!) }}
                <Badge v-if="itv?.estimated" variant="outline">Orientativa</Badge>
              </dd>
            </div>
          </dl>
        </section>

        <section v-if="summary" :class="sectionClass">
          <h2 class="text-[17px] font-bold">Qué respalda este historial</h2>
          <ul class="mt-2 space-y-2 text-[15px]">
            <li>
              <template v-if="summary.entries === 1">Un trabajo apuntado, {{ summary.with_invoice ? 'con' : 'sin' }} factura guardada.</template>
              <template v-else><strong>{{ summary.with_invoice }} de {{ summary.entries }}</strong> trabajos tienen factura guardada.</template>
            </li>
            <li v-if="summary.confirmed"><strong>{{ summary.confirmed }}</strong> los ha confirmado el propio taller.</li>
            <li v-if="summary.first_date">Hay datos desde el {{ formatDate(summary.first_date) }}.</li>
            <li v-if="summary.km_readings > 1" :class="{ 'text-destructive': !summary.km_consistent }">
              {{
                summary.km_consistent
                  ? `Las ${summary.km_readings} lecturas de kilómetros van en orden.`
                  : 'Hay lecturas de kilómetros que no cuadran entre sí. Pregunta al dueño.'
              }}
            </li>
            <li v-if="kmPerYear !== null">Hace unos {{ formatKm(kmPerYear) }} al año.</li>
          </ul>
          <KmChart class="mt-4" :readings="kmReadings" />
        </section>

        <section v-if="historyShared" :class="sectionClass">
          <h2 class="text-[17px] font-bold">Historial de mantenimiento</h2>
          <p v-if="!entries.length" class="mt-2 text-[15px] text-muted-foreground">Todavía no hay trabajos apuntados.</p>
          <ul v-else class="mt-2">
            <HistoryRow
              v-for="entry in entries"
              :key="entry.id"
              :title="entry.title"
              :date="entry.service_date"
              :km="entry.km_at_service"
              :invoice="entry.has_invoice"
              :amount="entry.cost !== undefined && entry.cost !== null ? euros(entry.cost) : null"
            >
              <p class="mt-1 text-sm text-muted-foreground">{{ maintenanceTypes[entry.type] ?? entry.type }}</p>
              <p v-if="entry.description" class="mt-1 text-[15px] text-muted-foreground">{{ entry.description }}</p>
              <JobPhotos v-if="entry.photos.length" :urls="entry.photos" :title="entry.title" />
              <p v-if="entry.confirmed_by" class="mt-1 flex items-center gap-1 text-sm font-medium text-primary">
                <BadgeCheck class="h-4 w-4" /> Confirmado por {{ entry.confirmed_by }}
              </p>
              <a
                v-if="entry.invoice_url"
                :href="entry.invoice_url"
                target="_blank"
                rel="noopener"
                class="mt-1 inline-flex min-h-11 items-center gap-1 text-sm font-bold text-link underline"
              >
                <FileText class="h-3.5 w-3.5" />
                Ver factura
              </a>
              <p v-else-if="entry.has_invoice" class="mt-1 text-sm text-muted-foreground">
                Con factura: el dueño no la ha hecho pública.
              </p>
              <p v-else-if="!entry.confirmed_by" class="mt-1 text-sm text-muted-foreground">
                Sin factura: dato aportado por el dueño.
              </p>
            </HistoryRow>
          </ul>
          <p class="mt-3 text-sm text-muted-foreground">
            El historial lo introduce el propietario. Solo están comprobados por un tercero los trabajos que confirma un taller.
          </p>
        </section>

        <p v-else class="text-center text-[15px] text-muted-foreground">
          El propietario no ha compartido el historial de mantenimiento.
        </p>

        <section v-if="issues" :class="sectionClass">
          <h2 class="text-[17px] font-bold">Averías abiertas</h2>
          <p v-if="!issues.length" class="mt-2 text-[15px] text-muted-foreground">No hay averías abiertas.</p>
          <ul v-else class="mt-2">
            <li v-for="issue in issues" :key="issue.id" class="border-t border-rule-soft py-2 first:border-t-0 first:pt-0 last:pb-0">
              <p class="text-[17px] font-bold">{{ issue.title }}</p>
              <p class="text-[15px] text-muted-foreground">{{ formatDate(issue.reported_date) }} · {{ formatKm(issue.km) }}</p>
              <p v-if="issue.description" class="text-[15px] text-muted-foreground">{{ issue.description }}</p>
            </li>
          </ul>
        </section>

        <section v-if="alerts?.length" :class="sectionClass">
          <h2 class="text-[17px] font-bold">Avisos</h2>
          <ul class="mt-2 space-y-2 text-[15px]">
            <li v-for="alert in alerts" :key="alert.id" class="flex items-center gap-2">
              <span class="h-2 w-2 shrink-0 rounded-full" :class="alert.stage === 'vencida' ? 'bg-destructive' : 'bg-warning'" />
              {{ alert.message }}
            </li>
          </ul>
        </section>

        <section v-if="documents" :class="sectionClass">
          <h2 class="text-[17px] font-bold">Documentos</h2>
          <p v-if="!documents.length" class="mt-2 text-[15px] text-muted-foreground">No hay documentos para enseñar.</p>
          <ul v-else class="mt-2">
            <li v-for="document in documents" :key="document.id" class="flex flex-wrap items-center justify-between gap-2 border-t border-rule-soft py-2 text-[15px] first:border-t-0 first:pt-0 last:pb-0">
              <span>
                {{ document.title || document.type }}
                <span v-if="document.document_date" class="text-muted-foreground"> · {{ formatDate(document.document_date) }}</span>
                <span v-if="document.amount !== undefined && document.amount !== null" class="text-muted-foreground"> · {{ euros(document.amount) }}</span>
              </span>
              <a :href="document.url" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center font-bold text-link underline">Abrir</a>
            </li>
          </ul>
        </section>

        <section v-if="expenses" :class="sectionClass">
          <h2 class="text-[17px] font-bold">Gastos</h2>
          <p v-if="!expenses.length" class="mt-2 text-[15px] text-muted-foreground">Todavía no hay gastos apuntados.</p>
          <ul v-else class="mt-2">
            <li v-for="expense in expenses" :key="expense.id" class="flex items-center justify-between gap-3 border-t border-rule-soft py-2 text-[15px] first:border-t-0 first:pt-0 last:pb-0">
              <span>{{ expense.category }} <span class="text-muted-foreground">· {{ formatDate(expense.spent_at) }}</span></span>
              <span class="shrink-0 font-bold tabular-nums">{{ euros(expense.amount) }}</span>
            </li>
          </ul>
        </section>

        <p class="py-4 text-center text-sm text-muted-foreground">
          Historial guardado en GarageOS.
          <Link :href="route('register')" class="font-bold text-link underline">Crea tu cuenta y lleva el de tu coche</Link>
        </p>
      </div>
    </div>
  </div>
</template>
