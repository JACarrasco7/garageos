<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { MapPin } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import RoutesMap from '@/Components/RoutesMap.vue'
import TripsNav from '@/Components/TripsNav.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { distanceKm } from '@/lib/trips'

interface TripRouteItem {
  id: number
  title: string
  region: string
  distance_km: number
  points: [number, number][]
  tags: string[]
  author: string
  recommendations: number
}

const props = defineProps<{
  routes: TripRouteItem[]
  search: string | null
  onlySaved: boolean
  length: string | null
  tags: string[]
  tagOptions: string[]
  lengthOptions: Record<string, string>
}>()

const query = ref(props.search ?? '')
const userLocation = ref<[number, number] | null>(null)
const locating = ref(false)
const locationError = ref('')

interface Filters {
  search: string
  saved: boolean
  length: string
  tags: string[]
}

const currentFilters = computed<Filters>(() => ({
  search: props.search ?? '',
  saved: props.onlySaved,
  length: props.length ?? '',
  tags: props.tags,
}))

const applyFilters = (changes: Partial<Filters>) => {
  const next = { ...currentFilters.value, ...changes }
  router.get(
    route('trips.routes.index'),
    {
      ...(next.search && { search: next.search }),
      ...(next.saved && { saved: 1 }),
      ...(next.length && { length: next.length }),
      ...(next.tags.length && { tags: next.tags }),
    },
    { preserveState: true, preserveScroll: true },
  )
}

const toggleLength = (value: string) => applyFilters({ length: props.length === value ? undefined : value })

const toggleTag = (tag: string) => applyFilters({
  tags: props.tags.includes(tag) ? props.tags.filter((item) => item !== tag) : [...props.tags, tag],
})

const routesWithDistance = computed(() => {
  const location = userLocation.value
  if (!location) return props.routes.map((item) => ({ ...item, fromMe: null as number | null }))

  return props.routes
    .map((item) => {
      const start = item.points?.[0]
      return { ...item, fromMe: start ? distanceKm(location, start) : Number.POSITIVE_INFINITY }
    })
    .sort((a, b) => a.fromMe - b.fromMe)
})

const locate = () => {
  if (!('geolocation' in navigator)) {
    locationError.value = 'Tu navegador no permite usar la ubicación.'
    return
  }
  locating.value = true
  locationError.value = ''
  navigator.geolocation.getCurrentPosition(
    (position) => {
      userLocation.value = [position.coords.latitude, position.coords.longitude]
      locating.value = false
    },
    (error) => {
      locating.value = false
      locationError.value = error.code === error.PERMISSION_DENIED
        ? 'No has dado permiso para usar tu ubicación.'
        : 'No se ha podido obtener tu ubicación. Inténtalo otra vez.'
    },
    { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 },
  )
}

const nearbyLabel = (distance: number | null) => {
  if (distance === null || !Number.isFinite(distance)) return null
  return distance < 10 ? `${distance.toFixed(1)} km` : `${Math.round(distance)} km`
}

const isFiltered = computed(() => Boolean(props.search || props.onlySaved || props.length || props.tags.length))
</script>

<template>
  <Head title="Rutas" />

  <WebLayout>
    <template #header>Rutas</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <TripsNav current="routes" />
        <Button as-child size="sm"><Link :href="route('trips.routes.create')">Dibujar una ruta</Link></Button>
      </div>

      <form class="flex items-end gap-2" @submit.prevent="applyFilters({ search: query })">
        <div class="flex-1 space-y-1">
          <Label for="search">Buscar por nombre o zona</Label>
          <Input id="search" v-model="query" type="search" maxlength="100" />
        </div>
        <Button type="submit" variant="outline">Buscar</Button>
        <Button type="button" :variant="onlySaved ? 'default' : 'outline'" :aria-pressed="onlySaved" @click="applyFilters({ saved: !onlySaved })">Guardadas</Button>
      </form>

      <div class="space-y-3">
        <div class="space-y-2">
          <p class="text-sm font-medium">Distancia</p>
          <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar por distancia">
            <Button
              v-for="(label, value) in lengthOptions"
              :key="value"
              type="button"
              size="sm"
              :variant="length === String(value) ? 'default' : 'outline'"
              :aria-pressed="length === String(value)"
              @click="toggleLength(String(value))"
            >
              {{ label }}
            </Button>
          </div>
        </div>
        <div v-if="tagOptions.length" class="space-y-2">
          <p class="text-sm font-medium">Etiquetas</p>
          <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar por etiquetas">
            <Button
              v-for="tag in tagOptions"
              :key="tag"
              type="button"
              size="sm"
              :variant="tags.includes(tag) ? 'default' : 'outline'"
              :aria-pressed="tags.includes(tag)"
              @click="toggleTag(tag)"
            >
              {{ tag }}
            </Button>
          </div>
        </div>
      </div>

      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="text-sm text-muted-foreground">Toca una marca del mapa para ver el nombre y abrir la ruta.</p>
          <Button type="button" size="sm" variant="outline" :disabled="locating" @click="locate">
            <MapPin class="h-4 w-4" /> {{ locating ? 'Buscando tu ubicación…' : 'Cerca de mí' }}
          </Button>
        </div>
        <RoutesMap :routes="routesWithDistance" />
        <p v-if="locationError" class="text-sm text-destructive" role="alert">{{ locationError }}</p>
      </div>

      <PageCard>
        <p v-if="!routesWithDistance.length" class="py-10 text-center text-muted-foreground">
          {{ onlySaved ? 'No tienes rutas guardadas.' : isFiltered ? 'No hay rutas con esos filtros.' : 'No hay rutas por aquí. Comparte la carretera que más te gusta.' }}
        </p>
        <ul v-else class="divide-y divide-border pt-2">
          <li v-for="item in routesWithDistance" :key="item.id">
            <Link :href="route('trips.routes.show', item.id)" class="flex justify-between gap-4 py-4">
              <span class="min-w-0">
                <span class="block font-medium text-foreground">{{ item.title }}</span>
                <span class="block text-sm text-muted-foreground">{{ item.region }} · {{ item.author }}<template v-if="item.recommendations"> · {{ item.recommendations }} {{ item.recommendations === 1 ? 'recomendación' : 'recomendaciones' }}</template></span>
                <span v-if="item.tags.length" class="mt-1 flex flex-wrap gap-1.5">
                  <Badge v-for="tag in item.tags" :key="tag" variant="secondary">{{ tag }}</Badge>
                </span>
              </span>
              <span class="shrink-0 text-right text-sm text-muted-foreground">
                <span class="block">unos {{ Math.round(item.distance_km) }} km</span>
                <span v-if="nearbyLabel(item.fromMe)" class="block text-primary">a {{ nearbyLabel(item.fromMe) }} de ti</span>
              </span>
            </Link>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
