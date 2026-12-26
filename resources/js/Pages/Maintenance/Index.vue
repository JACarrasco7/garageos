<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { maintenanceTypes } from '@/lib/maintenance'
import { euros, formatDate, formatKm } from '@/lib/format'
import { Wrench, Calendar, Fuel, CheckCircle2, FileText, Plus } from 'lucide-vue-next'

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
}

const props = defineProps<{
  vehicle?: Vehicle
  vehicles: Vehicle[]
  entries: MaintenanceEntry[]
  stats: {
    total_cost: number
    cost_per_km: number | null
    entries_count: number
  }
}>()

const vehicleName = (id: number) => {
  const vehicle = props.vehicles.find((item) => item.id === id)
  return vehicle ? `${vehicle.brand} ${vehicle.model}` : ''
}

const remove = (entry: MaintenanceEntry) => {
  const invoice = entry.document_id ? ' También se borra su factura.' : ''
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
      <Button v-for="item in vehicles" :key="item.id" as-child size="sm">
        <Link :href="route('maintenance.create', item.id)">
          <Plus class="w-4 h-4 mr-1" />
          Añadir{{ vehicles.length > 1 ? ` a ${item.brand} ${item.model}` : '' }}
        </Link>
      </Button>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
      <PageCard>
        <template #title>
          <CardHeader>
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-muted-foreground">Coste Total</p>
                <p class="text-2xl font-bold text-foreground">{{ euros(stats.total_cost) }}</p>
              </div>
              <div class="p-2 bg-primary/20 rounded-lg">
                <Wrench class="h-5 w-5 text-primary" />
              </div>
            </div>
          </CardHeader>
        </template>

        <CardContent class="pt-6" />
      </PageCard>

      <PageCard>
        <template #title>
          <CardHeader>
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-muted-foreground">Coste por Km</p>
                <p class="text-2xl font-bold text-foreground">{{ stats.cost_per_km === null ? '—' : `${euros(stats.cost_per_km)}/km` }}</p>
              </div>
              <div class="p-2 bg-accent/20 rounded-lg">
                <Fuel class="h-5 w-5 text-accent" />
              </div>
            </div>
          </CardHeader>
        </template>

        <CardContent class="pt-6" />
      </PageCard>

      <PageCard>
        <template #title>
          <CardHeader>
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-muted-foreground">Entradas</p>
                <p class="text-2xl font-bold text-foreground">{{ stats.entries_count }}</p>
              </div>
              <div class="p-2 bg-destructive/20 rounded-lg">
                <Calendar class="h-5 w-5 text-destructive" />
              </div>
            </div>
          </CardHeader>
        </template>

        <CardContent class="pt-6" />
      </PageCard>
    </div>

    <!-- Timeline -->
    <PageCard>
      <template #title>
        <CardHeader class="pb-3">
          <CardTitle class="text-lg font-semibold">Historial de Mantenimiento</CardTitle>
        </CardHeader>
      </template>

      <CardContent>
        <div v-if="!entries.length" class="text-center py-12">
          <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-muted mb-4">
            <Wrench class="h-8 w-8 text-muted-foreground" />
          </div>
          <h3 class="font-medium text-foreground mb-1">No hay entradas de mantenimiento</h3>
          <p class="text-sm text-muted-foreground">Añade tu primer registro</p>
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
