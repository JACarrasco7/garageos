<script setup lang="ts">
import { computed, ref } from 'vue'
import { Input } from '@/Components/ui/input'
import ServiceStamp from '@/Components/ServiceStamp.vue'
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import EmptyState from '@/Components/EmptyState.vue'
import JobPhotos from '@/Components/JobPhotos.vue'
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { maintenanceTypes } from '@/lib/maintenance'
import { euros } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'
import { Wrench, FileText, Plus } from 'lucide-vue-next'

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
  km_at_service: number | null
  service_date: string
  cost: number | string | null
  is_verified: boolean
  document_id: number | null
  workshop?: { name: string } | null
  photos: { id: number }[]
  created_by_name?: string | null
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

const { confirm } = useConfirm()

const remove = async (entry: MaintenanceEntry) => {
  const invoice = entry.document_id || entry.photos.length ? ' También se borran su factura y sus fotos.' : ''
  const confirmed = await confirm({
    title: 'Borrar mantenimiento',
    message: `¿Borrar «${entry.title}»?${invoice}`,
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('maintenance.destroy', entry.id), { preserveScroll: true })
}

const search = ref('')
const type = ref('')
// Sin tildes ni mayúsculas: "neumatico" encuentra "Neumáticos".
const plain = (text: string) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase()
const usedTypes = computed(() => [...new Set(props.entries.map((entry) => entry.type))])
const shown = computed(() =>
  props.entries.filter(
    (entry) =>
      (!type.value || entry.type === type.value) &&
      plain(`${entry.title} ${entry.description ?? ''} ${entry.workshop?.name ?? ''}`).includes(plain(search.value.trim())),
  ),
)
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
        <EmptyState
          v-if="!entries.length"
          compact
          :icon="Wrench"
          title="No hay nada apuntado"
          description="Empieza por el último cambio de aceite."
        />

        <div v-if="entries.length > 3" class="flex flex-wrap gap-2 pb-2">
          <Input v-model="search" type="search" placeholder="Buscar en el historial" aria-label="Buscar en el historial" class="min-w-0 flex-1 basis-48" />
          <select v-model="type" aria-label="Tipo de trabajo" class="h-10 rounded-md border border-input bg-background px-3 text-sm">
            <option value="">Todos los tipos</option>
            <option v-for="value in usedTypes" :key="value" :value="value">{{ maintenanceTypes[value] }}</option>
          </select>
        </div>
        <p v-if="entries.length && !shown.length" class="py-6 text-center text-sm text-muted-foreground">Ningún trabajo coincide.</p>
        <ol v-if="entries.length" class="divide-y divide-rule-soft">
          <li v-for="entry in shown" :key="entry.id" class="flex gap-4 border-t border-rule-soft py-4 first:border-t-2 first:border-rule first:pt-0">
            <ServiceStamp :date="entry.service_date" :km="entry.km_at_service" :verified="entry.is_verified" />
            <div class="min-w-0 flex-1">
              <p v-if="vehicles.length > 1" class="text-xs text-muted-foreground">{{ vehicleName(entry.vehicle_id) }}</p>
              <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                <h4 class="text-[17px] font-bold">{{ entry.title }}</h4>
                <p v-if="entry.cost" class="font-medium tabular-nums">{{ euros(entry.cost) }}</p>
              </div>
              <p class="text-sm text-muted-foreground">{{ maintenanceTypes[entry.type] }}</p>
              <p v-if="entry.description" class="mt-1 text-sm text-muted-foreground">{{ entry.description }}</p>
              <p v-if="entry.created_by_name" class="mt-1 text-sm text-muted-foreground">Apuntado por {{ entry.created_by_name }}</p>
              <JobPhotos :urls="entry.photos.map((photo) => route('maintenance.photo', photo.id))" :title="entry.title" />
                <div class="flex flex-wrap gap-3 mt-2 text-xs text-muted-foreground">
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
                  <Link :href="route('maintenance.edit', entry.id)" class="ml-auto underline">Editar</Link>
                  <button type="button" class="underline" @click="remove(entry)">Borrar</button>
                </div>
            </div>
          </li>
        </ol>
      </CardContent>
    </PageCard>
  </WebLayout>
</template>
