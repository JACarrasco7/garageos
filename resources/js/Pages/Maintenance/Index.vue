<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import JobPhotos from '@/Components/JobPhotos.vue'
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { maintenanceTypes } from '@/lib/maintenance'
import { euros, formatDate, formatKm } from '@/lib/format'
import { Wrench, Calendar, CheckCircle2, FileText, Plus } from 'lucide-vue-next'

interface Vehicle {
  id: number
  plate: string
  brand: string
  model: string
}

interface MaintenanceEntry {
  id: number
  vehicle_id: number
  type: string
  title: string
  description: string | null
  km_at_service: number
  service_date: string
  cost: number | string | null
  is_verified: boolean
  document_id: number | null
  workshop?: { name: string } | null
  photos: { id: number }[]
}

const props = defineProps<{
  vehicle?: Vehicle
  vehicles: Vehicle[]
  entries: MaintenanceEntry[]
  stats: {
    total_cost: number
    with_invoice: number
    entries_count: number
  }
}>()

const vehicleName = (id: number) => {
  const vehicle = props.vehicles.find((item) => item.id === id)
  return vehicle ? `${vehicle.brand} ${vehicle.model}` : ''
}

const remove = (entry: MaintenanceEntry) => {
  const invoice = entry.document_id || entry.photos.length ? ' También se borran su factura y sus fotos.' : ''
  if (window.confirm(`¿Borrar «${entry.title}»?${invoice}`)) {
    router.delete(route('maintenance.destroy', entry.id), { preserveScroll: true })
  }
}
</script>

<template>
  <Head title="Mantenimiento" />

  <WebLayout>
    <template #header>
      <span v-if="vehicle && vehicles.length === 1">
        Mantenimiento · {{ vehicle.brand }} {{ vehicle.model }}
      </span>
      <span v-else>
        Mantenimiento
      </span>
    </template>

    <div class="flex flex-wrap justify-end gap-2 mb-4">
      <Button v-if="vehicle && vehicles.length === 1" as-child size="sm" variant="outline">
        <Link :href="route('maintenance.bulk', vehicle.id)">Pasar trabajos antiguos</Link>
      </Button>
      <Button v-for="item in vehicles" :key="item.id" as-child size="sm">
        <Link :href="route('maintenance.create', item.id)">
          <Plus class="w-4 h-4 mr-1" />
          Añadir{{ vehicles.length > 1 ? ` a ${item.brand} ${item.model}` : '' }}
        </Link>
      </Button>
    </div>

    <!-- Stats -->
    <dl class="mb-6 grid grid-cols-3 gap-4">
      <div>
        <dt class="text-sm text-muted-foreground">Gastado</dt>
        <dd class="text-xl font-semibold tabular-nums">{{ euros(stats.total_cost) }}</dd>
      </div>
      <div>
        <dt class="text-sm text-muted-foreground">Con factura</dt>
        <dd class="text-xl font-semibold tabular-nums">{{ stats.with_invoice }}</dd>
      </div>
      <div>
        <dt class="text-sm text-muted-foreground">Trabajos</dt>
        <dd class="text-xl font-semibold tabular-nums">{{ stats.entries_count }}</dd>
      </div>
    </dl>

    <!-- Timeline -->
    <PageCard>
      <template #title>
        <CardHeader class="pb-3">
          <CardTitle class="text-lg font-semibold">Historial</CardTitle>
        </CardHeader>
      </template>

      <CardContent>
        <div v-if="!entries.length" class="text-center py-12">
          <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-muted mb-4">
            <Wrench class="h-8 w-8 text-muted-foreground" />
          </div>
          <h3 class="font-medium text-foreground mb-1">No hay nada apuntado</h3>
          <p class="text-sm text-muted-foreground">Empieza por el último cambio de aceite.</p>
        </div>

        <div v-else class="relative">
          <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-border"></div>
          <div class="space-y-6">
            <div
              v-for="entry in entries"
              :key="entry.id"
              class="relative pl-10"
            >
              <div class="absolute -left-3 w-7 h-7 rounded-full bg-primary border-4 border-background"></div>
              <div class="glass-panel-card p-4">
                <div class="flex justify-between items-start">
                  <div>
                    <p v-if="vehicles.length > 1" class="text-xs text-muted-foreground">{{ vehicleName(entry.vehicle_id) }}</p>
                    <Badge variant="outline" class="text-xs uppercase">
                      {{ maintenanceTypes[entry.type] }}
                    </Badge>
                    <h4 class="font-medium mt-1">{{ entry.title }}</h4>
                    <p v-if="entry.description" class="text-sm text-muted-foreground mt-1">{{ entry.description }}</p>
                  </div>
                  <div class="text-right">
                    <p class="text-sm text-muted-foreground">{{ formatDate(entry.service_date) }}</p>
                    <p v-if="entry.cost" class="font-medium">{{ euros(entry.cost) }}</p>
                  </div>
                </div>
                <JobPhotos :urls="entry.photos.map((photo) => route('maintenance.photo', photo.id))" :title="entry.title" />
                <div class="flex flex-wrap gap-3 mt-2 text-xs text-muted-foreground">
                  <span class="flex items-center gap-1">
                    <Calendar class="h-3 w-3" />
                    {{ formatKm(entry.km_at_service) }}
                  </span>
                  <a
                    v-if="entry.document_id"
                    :href="route('maintenance.invoice', entry.id)"
                    target="_blank"
                    rel="noopener"
                    class="flex items-center gap-1 text-primary underline"
                  >
                    <FileText class="h-3 w-3" />
                    Ver factura
                  </a>
                  <span v-if="entry.workshop">{{ entry.workshop.name }}</span>
                  <span v-if="entry.is_verified" class="flex items-center gap-1 text-green-600">
                    <CheckCircle2 class="h-3 w-3" />
                    Confirmado por el taller
                  </span>
                  <Link :href="route('maintenance.edit', entry.id)" class="ml-auto underline">Editar</Link>
                  <button type="button" class="underline" @click="remove(entry)">Borrar</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </CardContent>
    </PageCard>
  </WebLayout>
</template>
