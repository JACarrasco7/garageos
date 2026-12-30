<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { Car, Plus } from 'lucide-vue-next'
import PlateBadge from '@/Components/PlateBadge.vue'
import WebLayout from '@/layouts/WebLayout.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { formatKm } from '@/lib/format'
import { fuelTypes } from '@/lib/vehicle'

defineProps<{
  vehicles: {
    id: number
    plate: string
    brand: string
    model: string
    year: number
    fuel_type: string
    current_km: number
    is_active: boolean
    cover: string | null
  }[]
  sharedVehicles: {
    id: number
    brand: string
    model: string
    plate: string
    year: number
    current_km?: number
    owner: string | null
  }[]
}>()
</script>

<template>
  <Head title="Mis coches" />

  <WebLayout>
    <template #header>Mis coches</template>

    <div v-if="!vehicles.length" class="py-16 text-center">
      <Car class="mx-auto mb-4 h-10 w-10 text-muted-foreground" />
      <h2 class="text-lg font-semibold">Todavía no tienes ningún coche</h2>
      <p class="mb-5 mt-1 text-sm text-muted-foreground">Con seis datos basta para empezar.</p>
      <Button as-child><Link :href="route('vehicles.create')">Añadir un coche</Link></Button>
    </div>

    <template v-else>
      <div class="mb-4 flex justify-end">
        <Button as-child size="sm">
          <Link :href="route('vehicles.create')"><Plus class="h-4 w-4" /> Añadir</Link>
        </Button>
      </div>
      <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <li v-for="vehicle in vehicles" :key="vehicle.id">
          <Link
            :href="route('vehicles.show', vehicle.id)"
            class="flex items-center gap-4 rounded-xl border border-border bg-card p-5 transition-colors hover:border-primary"
          >
            <img v-if="vehicle.cover" :src="vehicle.cover" alt="" class="h-20 w-20 shrink-0 rounded-lg object-cover" />
            <span v-else class="flex h-20 w-20 shrink-0 items-center justify-center rounded-lg bg-muted">
              <Car class="h-8 w-8 text-muted-foreground" />
            </span>
            <span class="min-w-0 text-sm text-muted-foreground">
              <span class="block truncate text-lg font-semibold text-foreground">{{ vehicle.brand }} {{ vehicle.model }}</span>
              <span class="mt-1 flex flex-wrap items-center gap-2"><PlateBadge :plate="vehicle.plate" /> {{ vehicle.year }} · {{ fuelTypes[vehicle.fuel_type] ?? vehicle.fuel_type }}</span>
              <span class="block">{{ formatKm(vehicle.current_km) }}</span>
              <Badge v-if="!vehicle.is_active" variant="secondary" class="mt-1">Desactivado</Badge>
            </span>
          </Link>
        </li>
      </ul>
    </template>

    <section v-if="sharedVehicles.length" class="mt-10 space-y-4">
      <div>
        <h2 class="text-lg font-semibold">Compartidos conmigo</h2>
        <p class="text-sm text-muted-foreground">
          Coches de casa que puedes consultar y donde puedes apuntar kilómetros, mantenimientos y averías.
        </p>
      </div>
      <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <li v-for="vehicle in sharedVehicles" :key="vehicle.id">
          <Link
            :href="route('shared.vehicles.show', vehicle.id)"
            class="flex h-full items-center gap-4 rounded-xl border border-border bg-card p-5 transition-colors hover:border-primary"
          >
            <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-lg bg-muted">
              <Car class="h-8 w-8 text-muted-foreground" />
            </span>
            <span class="min-w-0 text-sm text-muted-foreground">
              <span class="block truncate text-lg font-semibold text-foreground">{{ vehicle.brand }} {{ vehicle.model }}</span>
              <span class="mt-1 flex flex-wrap items-center gap-2"><PlateBadge :plate="vehicle.plate" /> {{ vehicle.year }}</span>
              <span v-if="vehicle.current_km !== undefined" class="block">{{ formatKm(vehicle.current_km) }}</span>
              <span v-if="vehicle.owner" class="block">De {{ vehicle.owner }}</span>
            </span>
          </Link>
        </li>
      </ul>
    </section>
  </WebLayout>
</template>
