<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Car, History } from 'lucide-vue-next'
import { formatKm } from '@/lib/format'

export interface ListingCardData {
  id: number
  title: string
  price: string
  is_negotiable: boolean
  location_city: string
  location_region: string
  status: string
  expired: boolean
  photo: string | null
  year: number | null
  current_km: number | null
  fuel_type: string | null
  has_history: boolean
}

defineProps<{ listing: ListingCardData }>()

const price = (value: string) =>
  Number(value).toLocaleString('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 })
</script>

<template>
  <Link :href="route('marketplace.show-listing', listing.id)" class="glass-panel-card block overflow-hidden">
    <img v-if="listing.photo" :src="listing.photo" :alt="listing.title" loading="lazy" class="aspect-[4/3] w-full object-cover" />
    <div v-else class="flex aspect-[4/3] w-full items-center justify-center bg-muted/60">
      <Car class="h-12 w-12 text-muted-foreground" />
    </div>
    <div class="space-y-1 p-4">
      <p class="text-lg font-semibold tabular-nums text-foreground">{{ price(listing.price) }}</p>
      <p class="font-medium text-foreground">{{ listing.title }}</p>
      <p class="text-sm text-muted-foreground">
        <template v-if="listing.year">{{ listing.year }} · </template>
        <template v-if="listing.current_km">{{ formatKm(listing.current_km) }} · </template>
        {{ listing.location_city }}
      </p>
      <p v-if="listing.has_history" class="flex items-center gap-1 text-sm font-medium text-primary">
        <History class="h-4 w-4" /> Enseña su historial
      </p>
      <slot />
    </div>
  </Link>
</template>
