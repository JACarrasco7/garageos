<script setup lang="ts">
import { fuelTypes } from '@/lib/vehicle'
import { Head } from '@inertiajs/vue3'
import JobPhotos from '@/Components/JobPhotos.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { BadgeCheck, FileText } from 'lucide-vue-next'
import PlateBadge from '@/Components/PlateBadge.vue'
import KmChart from '@/Components/KmChart.vue'
import { maintenanceTypes } from '@/lib/maintenance'
import { euros, formatDate, formatKm } from '@/lib/format'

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
  km_at_service: number | null
  confirmed_by: string | null
  has_invoice: boolean
  cost?: string | null
  photos: string[]
  invoice_url: string | null
}

defineProps<{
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
</script>

<template>
  <Head :title="`${vehicle.brand} ${vehicle.model}`">
    <meta name="robots" content="noindex" />
  </Head>

  <div class="min-h-screen bg-background py-8">
    <div class="max-w-2xl mx-auto px-4 space-y-4">
      <div v-if="photos.length" class="flex snap-x gap-3 overflow-x-auto pb-2">
        <img
          v-for="(photo, index) in photos"
          :key="photo.url"
          :src="photo.url"
          :alt="photo.caption || `${vehicle.brand} ${vehicle.model}, foto ${index + 1}`"
          width="640"
          height="256"
          :loading="index ? 'lazy' : 'eager'"
          class="h-64 max-w-[85%] shrink-0 snap-start rounded-xl object-cover"
        />
      </div>

      <Card>
        <CardHeader>
          <h1 class="text-2xl font-semibold leading-none tracking-tight">{{ vehicle.brand }} {{ vehicle.model }}</h1>
        </CardHeader>
        <CardContent>
          <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
              <dt class="text-muted-foreground">Matrícula</dt>
              <dd><PlateBadge :plate="vehicle.plate" /></dd>
            </div>
            <div v-if="vehicle.vin">
              <dt class="text-muted-foreground">Bastidor</dt>
              <dd class="font-medium">{{ vehicle.vin }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Año</dt>
              <dd class="font-medium">{{ vehicle.year }}</dd>
            </div>
            <div v-if="vehicle.current_km !== undefined">
              <dt class="text-muted-foreground">Km</dt>
              <dd class="font-medium">{{ formatKm(vehicle.current_km) }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Combustible</dt>
              <dd class="font-medium">{{ fuelTypes[vehicle.fuel_type] ?? vehicle.fuel_type }}</dd>
            </div>
            <div v-if="vehicle.engine_cc">
              <dt class="text-muted-foreground">Cilindrada</dt>
              <dd class="font-medium">{{ vehicle.engine_cc }} cc</dd>
            </div>
            <div v-if="vehicle.power_hp">
              <dt class="text-muted-foreground">Potencia</dt>
              <dd class="font-medium">{{ vehicle.power_hp }} CV</dd>
            </div>
            <div v-if="itv?.next_date || vehicle.itv_expiry">
              <dt class="text-muted-foreground">ITV hasta</dt>
              <dd class="flex flex-wrap items-center gap-2 font-medium">
                {{ formatDate((itv?.next_date ?? vehicle.itv_expiry)!) }}
                <Badge v-if="itv?.estimated" variant="outline">Orientativa</Badge>
              </dd>
            </div>
          </dl>
        </CardContent>
      </Card>

      <Card v-if="itv">
        <CardHeader>
          <CardTitle class="text-lg">ITV</CardTitle>
        </CardHeader>
        <CardContent class="space-y-2 text-sm">
          <p class="flex flex-wrap items-center gap-2">
            <Badge variant="outline">{{ itv.status_label }}</Badge>
            <span v-if="itv.last_date" class="text-muted-foreground">Última: {{ formatDate(itv.last_date) }}</span>
            <span v-if="itv.last_result_label" class="text-muted-foreground">· {{ itv.last_result_label }}</span>
          </p>
          <p v-if="itv.days_left !== null" class="text-muted-foreground">
            {{ itv.days_left < 0 ? 'Caducada' : itv.days_left === 0 ? 'Vence hoy' : `Faltan ${itv.days_left} días` }}
          </p>
          <p v-if="itv.second_visit_deadline" class="text-muted-foreground">
            Segunda visita hasta el {{ formatDate(itv.second_visit_deadline) }}
          </p>
        </CardContent>
      </Card>

      <Card v-if="summary">
        <CardHeader>
          <CardTitle class="text-lg">Qué respalda este historial</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4 text-sm">
          <ul class="space-y-2">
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
          <KmChart :readings="kmReadings" />
        </CardContent>
      </Card>

      <Card v-if="historyShared">
        <CardHeader>
          <CardTitle class="text-lg">Historial de mantenimiento</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <p v-if="!entries.length" class="text-sm text-muted-foreground">Todavía no hay trabajos apuntados.</p>

          <div v-for="entry in entries" :key="entry.id" class="border-l-2 border-border pl-4">
            <div class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
              <Badge variant="outline">{{ maintenanceTypes[entry.type] ?? entry.type }}</Badge>
              <span>{{ formatDate(entry.service_date) }}</span>
              <span v-if="entry.km_at_service !== null">{{ formatKm(entry.km_at_service) }}</span>
            </div>
            <p class="font-medium mt-1">{{ entry.title }}</p>
            <p v-if="entry.description" class="text-sm text-muted-foreground">{{ entry.description }}</p>
            <p v-if="entry.cost !== undefined && entry.cost !== null" class="text-sm text-muted-foreground">{{ euros(entry.cost) }}</p>
            <JobPhotos :urls="entry.photos" :title="entry.title" />
            <p v-if="entry.confirmed_by" class="mt-1 flex items-center gap-1 text-sm font-medium text-primary">
              <BadgeCheck class="h-4 w-4" /> Confirmado por {{ entry.confirmed_by }}
            </p>
            <a
              v-if="entry.invoice_url"
              :href="entry.invoice_url"
              target="_blank"
              rel="noopener"
              class="inline-flex items-center gap-1 text-sm text-primary underline mt-1"
            >
              <FileText class="h-3 w-3" />
              Ver factura
            </a>
            <p v-else-if="entry.has_invoice" class="text-xs text-muted-foreground mt-1">
              Con factura (el dueño no la ha hecho pública)
            </p>
            <p v-else-if="!entry.confirmed_by" class="text-xs text-muted-foreground mt-1">Sin factura: dato aportado por el dueño</p>
          </div>

          <p class="text-xs text-muted-foreground">
            El historial lo introduce el propietario. Solo están comprobados por un tercero los trabajos que confirma un taller.
          </p>
        </CardContent>
      </Card>

      <p v-else class="text-sm text-muted-foreground text-center">
        El propietario no ha compartido el historial de mantenimiento.
      </p>

      <Card v-if="issues">
        <CardHeader>
          <CardTitle class="text-lg">Averías abiertas</CardTitle>
        </CardHeader>
        <CardContent class="space-y-3 text-sm">
          <p v-if="!issues.length" class="text-muted-foreground">No hay averías abiertas.</p>
          <div v-for="issue in issues" :key="issue.id" class="border-l-2 border-border pl-4">
            <p class="font-medium">{{ issue.title }}</p>
            <p class="text-muted-foreground">{{ formatDate(issue.reported_date) }} · {{ formatKm(issue.km) }}</p>
            <p v-if="issue.description" class="text-muted-foreground">{{ issue.description }}</p>
          </div>
        </CardContent>
      </Card>

      <Card v-if="alerts?.length">
        <CardHeader>
          <CardTitle class="text-lg">Avisos</CardTitle>
        </CardHeader>
        <CardContent class="space-y-2 text-sm">
          <p v-for="alert in alerts" :key="alert.id" class="flex items-center gap-2">
            <span class="h-2 w-2 shrink-0 rounded-full" :class="alert.stage === 'vencida' ? 'bg-destructive' : 'bg-warning'" />
            {{ alert.message }}
          </p>
        </CardContent>
      </Card>

      <Card v-if="documents">
        <CardHeader>
          <CardTitle class="text-lg">Documentos</CardTitle>
        </CardHeader>
        <CardContent class="space-y-2 text-sm">
          <p v-if="!documents.length" class="text-muted-foreground">No hay documentos para enseñar.</p>
          <div v-for="document in documents" :key="document.id" class="flex flex-wrap items-center justify-between gap-2">
            <span>
              {{ document.title || document.type }}
              <span v-if="document.document_date" class="text-muted-foreground"> · {{ formatDate(document.document_date) }}</span>
              <span v-if="document.amount !== undefined && document.amount !== null" class="text-muted-foreground"> · {{ euros(document.amount) }}</span>
            </span>
            <a :href="document.url" target="_blank" rel="noopener" class="text-primary underline">Abrir</a>
          </div>
        </CardContent>
      </Card>

      <Card v-if="expenses">
        <CardHeader>
          <CardTitle class="text-lg">Gastos</CardTitle>
        </CardHeader>
        <CardContent class="space-y-2 text-sm">
          <p v-if="!expenses.length" class="text-muted-foreground">Todavía no hay gastos apuntados.</p>
          <div v-for="expense in expenses" :key="expense.id" class="flex items-center justify-between gap-3">
            <span>{{ expense.category }} <span class="text-muted-foreground">· {{ formatDate(expense.spent_at) }}</span></span>
            <span class="font-medium tabular-nums">{{ euros(expense.amount) }}</span>
          </div>
        </CardContent>
      </Card>

      <p class="pt-4 text-center text-sm text-muted-foreground">
        Historial guardado en GarageOS.
        <a :href="route('register')" class="text-primary underline">Lleva el de tu coche gratis</a>
      </p>
    </div>
  </div>
</template>
