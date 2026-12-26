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
import { formatDate, formatKm } from '@/lib/format'

interface PublicVehicle {
  plate: string
  brand: string
  model: string
  year: number
  fuel_type: string
  current_km: number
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
  km_at_service: number
  confirmed_by: string | null
  has_invoice: boolean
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
          :loading="index ? 'lazy' : 'eager'"
          class="h-64 max-w-[85%] shrink-0 snap-start rounded-xl object-cover"
        />
      </div>

      <Card>
        <CardHeader>
          <CardTitle class="text-2xl">{{ vehicle.brand }} {{ vehicle.model }}</CardTitle>
        </CardHeader>
        <CardContent>
          <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
              <dt class="text-muted-foreground">Matrícula</dt>
              <dd><PlateBadge :plate="vehicle.plate" /></dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Año</dt>
              <dd class="font-medium">{{ vehicle.year }}</dd>
            </div>
            <div>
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
            <div v-if="vehicle.itv_expiry">
              <dt class="text-muted-foreground">ITV hasta</dt>
              <dd class="font-medium">{{ formatDate(vehicle.itv_expiry) }}</dd>
            </div>
          </dl>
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
              <span>{{ formatKm(entry.km_at_service) }}</span>
            </div>
            <p class="font-medium mt-1">{{ entry.title }}</p>
            <p v-if="entry.description" class="text-sm text-muted-foreground">{{ entry.description }}</p>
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

      <p class="pt-4 text-center text-sm text-muted-foreground">
        Historial guardado en GarageOS.
        <a :href="route('register')" class="text-primary underline">Lleva el de tu coche gratis</a>
      </p>
    </div>
  </div>
</template>
