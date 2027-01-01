<script setup lang="ts">
import { computed, defineAsyncComponent, reactive, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import EmptyState from '@/Components/EmptyState.vue'
import { Wrench } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select'
import type { Place } from '@/Components/WorkshopMap.vue'

// Leaflet solo se descarga si de verdad hay talleres que pintar en el mapa.
const WorkshopMap = defineAsyncComponent(() => import('@/Components/WorkshopMap.vue'))

const props = defineProps<{
  meta: { title: string; description: string }
  workshops: {
    data: {
      id: number
      name: string
      city: string | null
      province: string | null
      rating: number | null
      reviews_count: number
      distance_km: number | null
      attribution: string | null
    }[]
    prev_page_url: string | null
    next_page_url: string | null
  }
  filters: {
    search: string | null
    service: string | null
    brand: string | null
    min_rating: number | null
    distance: number | null
    sort: 'rating' | 'distance'
    lat: number | null
    lng: number | null
  }
  services: string[]
  brands: string[]
  places: Place[]
  placesTruncated: boolean
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))
const showMoreFilters = ref(false)

const form = reactive({
  search: props.filters.search ?? '',
  service: props.filters.service ?? 'any',
  brand: props.filters.brand ?? 'any',
  min_rating: props.filters.min_rating === null ? 'any' : String(props.filters.min_rating),
  distance: props.filters.distance === null ? 'any' : String(props.filters.distance),
  sort: props.filters.sort,
})
const location = ref<{ lat: number; lng: number } | null>(
  props.filters.lat !== null && props.filters.lng !== null ? { lat: props.filters.lat, lng: props.filters.lng } : null,
)
const locating = ref(false)
const locationError = ref('')

const find = () => {
  const query: Record<string, string | number> = {}
  if (form.search.trim()) query.search = form.search.trim()
  if (form.service !== 'any') query.service = form.service
  if (form.brand !== 'any') query.brand = form.brand
  if (form.min_rating !== 'any') query.min_rating = form.min_rating
  if (form.distance !== 'any' && location.value) query.distance = form.distance
  if (form.sort !== 'rating') query.sort = form.sort
  if (location.value) {
    query.lat = location.value.lat
    query.lng = location.value.lng
  }
  router.get(route('workshops.public'), query, { preserveState: true, preserveScroll: true })
}

const useLocation = () => {
  if (!('geolocation' in navigator)) {
    locationError.value = 'Tu navegador no puede compartir la ubicación.'
    return
  }
  locating.value = true
  locationError.value = ''
  navigator.geolocation.getCurrentPosition(
    (position) => {
      locating.value = false
      location.value = {
        lat: Math.round(position.coords.latitude * 1000) / 1000,
        lng: Math.round(position.coords.longitude * 1000) / 1000,
      }
      find()
    },
    () => {
      locating.value = false
      locationError.value = 'No hemos podido saber dónde estás. Puedes buscar por servicio, marca o nombre.'
    },
    { timeout: 10000, maximumAge: 300000 },
  )
}

const clearLocation = () => {
  location.value = null
  form.distance = 'any'
  if (form.sort === 'distance') form.sort = 'rating'
  find()
}

const hasFilters = computed(
  () =>
    Boolean(form.search.trim()) ||
    form.service !== 'any' ||
    form.brand !== 'any' ||
    form.min_rating !== 'any' ||
    form.distance !== 'any' ||
    location.value !== null,
)
const km = (value: number) => value.toLocaleString('es-ES', { maximumFractionDigits: 1 })
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <component :is="layout">
    <template v-if="loggedIn" #header>Talleres</template>
    <template v-else #title>Talleres</template>

    <div class="mx-auto max-w-6xl space-y-6" :class="loggedIn ? '' : 'px-4 py-8'">
      <div class="space-y-1">
        <p class="text-muted-foreground">Pueden confirmar en tu historial los trabajos que te hacen.</p>
      </div>

      <form class="space-y-3 rounded-[10px] border border-border bg-card p-4" @submit.prevent="find">
        <div class="flex flex-col gap-3 md:flex-row md:items-end">
          <div class="min-w-0 flex-1 space-y-1">
            <Label for="search">Nombre, ciudad o provincia</Label>
            <Input id="search" v-model="form.search" type="search" maxlength="100" class="h-11" />
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <Button type="submit" class="min-h-11">Buscar</Button>
            <Button type="button" variant="outline" class="min-h-11" :disabled="locating" @click="useLocation">
              {{ locating ? 'Buscando…' : location ? 'Cambiar mi ubicación' : 'Cerca de mí' }}
            </Button>
            <Button
              type="button"
              variant="outline"
              class="min-h-11 md:hidden"
              :aria-expanded="showMoreFilters"
              aria-controls="more-filters"
              @click="showMoreFilters = !showMoreFilters"
            >
              {{ showMoreFilters ? 'Menos filtros' : 'Más filtros' }}
            </Button>
          </div>
        </div>
        <div id="more-filters" class="gap-3 sm:grid-cols-2 md:grid-cols-4" :class="showMoreFilters ? 'grid' : 'hidden md:grid'">
          <div v-if="services.length" class="space-y-1">
            <Label for="service">Servicio</Label>
            <Select v-model="form.service">
              <SelectTrigger id="service" class="w-full"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="any">Cualquiera</SelectItem>
                <SelectItem v-for="service in services" :key="service" :value="service">{{ service }}</SelectItem>
              </SelectContent>
            </Select>
          </div>
          <div v-if="brands.length" class="space-y-1">
            <Label for="brand">Marca</Label>
            <Select v-model="form.brand">
              <SelectTrigger id="brand" class="w-full"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="any">Cualquiera</SelectItem>
                <SelectItem v-for="brand in brands" :key="brand" :value="brand">{{ brand }}</SelectItem>
              </SelectContent>
            </Select>
          </div>
          <div class="space-y-1">
            <Label for="min_rating">Nota mínima</Label>
            <Select v-model="form.min_rating">
              <SelectTrigger id="min_rating" class="w-full"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="any">Cualquiera</SelectItem>
                <SelectItem value="3">3 o más</SelectItem>
                <SelectItem value="4">4 o más</SelectItem>
                <SelectItem value="4.5">4,5 o más</SelectItem>
              </SelectContent>
            </Select>
          </div>
          <div class="space-y-1">
            <Label for="distance">Distancia</Label>
            <Select v-model="form.distance" :disabled="!location">
              <SelectTrigger id="distance" class="w-full"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="any">Cualquiera</SelectItem>
                <SelectItem value="5">Hasta 5 km</SelectItem>
                <SelectItem value="10">Hasta 10 km</SelectItem>
                <SelectItem value="25">Hasta 25 km</SelectItem>
                <SelectItem value="50">Hasta 50 km</SelectItem>
                <SelectItem value="100">Hasta 100 km</SelectItem>
              </SelectContent>
            </Select>
            <p v-if="!location" class="text-sm text-muted-foreground">Pulsa «Cerca de mí» para usar la distancia.</p>
          </div>
          <div class="space-y-1">
            <Label for="sort">Ordenar por</Label>
            <Select v-model="form.sort">
              <SelectTrigger id="sort" class="w-full"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="rating">Mejor valorados</SelectItem>
                <SelectItem v-if="location" value="distance">Más cercanos</SelectItem>
              </SelectContent>
            </Select>
          </div>
        </div>
        <div v-if="location || locationError" class="flex flex-wrap items-center gap-3">
          <Button v-if="location" type="button" variant="ghost" size="sm" class="min-h-11" @click="clearLocation">Quitar ubicación</Button>
          <span v-if="location" class="text-sm text-muted-foreground">
            Tu ubicación solo se usa para esta búsqueda; no la guardamos.
          </span>
          <p v-if="locationError" class="text-sm text-destructive">{{ locationError }}</p>
        </div>
      </form>

      <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
        <div v-if="places.length" class="space-y-1 lg:sticky lg:top-0">
          <WorkshopMap :places="places" linked height-class="h-64 lg:h-[26rem]" />
        </div>

        <div class="space-y-4">
          <p v-if="placesTruncated" class="text-sm text-muted-foreground" role="status">
            El mapa solo muestra los primeros {{ places.length }} talleres. Afina la búsqueda para verlos todos.
          </p>

          <div v-if="!workshops.data.length" class="rounded-[10px] border border-border bg-card">
            <EmptyState
              :icon="Wrench"
              :title="hasFilters ? 'No hay talleres con esos filtros' : 'Todavía no hay talleres aquí'"
              :description="hasFilters ? 'Prueba a quitar alguno.' : ''"
            >
              <template #action>
                <div class="flex flex-wrap justify-center gap-2">
                  <Button v-if="hasFilters" as-child variant="outline" class="min-h-11"><Link :href="route('workshops.public')">Quitar filtros</Link></Button>
                  <Button as-child variant="outline" class="min-h-11"><Link :href="route('community.index')">Preguntar en el foro</Link></Button>
                </div>
              </template>
            </EmptyState>
          </div>
          <ul v-else class="rounded-[10px] border border-border bg-card px-4">
            <li v-for="workshop in workshops.data" :key="workshop.id">
              <Link
                :href="route('workshops.public.show', workshop.id)"
                class="flex min-h-11 items-start justify-between gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-3"
              >
                <span class="min-w-0 flex-1">
                  <span class="block break-words text-[17px] font-bold leading-snug text-foreground">{{ workshop.name }}</span>
                  <span class="block text-[15px] text-muted-foreground">{{ [workshop.city, workshop.province].filter(Boolean).join(', ') }}</span>
                  <span v-if="workshop.attribution" class="block text-sm text-muted-foreground">Datos de {{ workshop.attribution }}</span>
                  <span v-if="workshop.distance_km !== null" class="block text-[15px] text-muted-foreground">
                    a {{ km(workshop.distance_km) }} km
                  </span>
                </span>
                <span class="shrink-0 text-right text-[15px] text-muted-foreground">
                  <template v-if="workshop.rating !== null">
                    <strong class="font-bold text-foreground">{{ workshop.rating.toLocaleString('es-ES') }}</strong> de 5
                    <span class="block">{{ workshop.reviews_count }} {{ workshop.reviews_count === 1 ? 'opinión' : 'opiniones' }}</span>
                  </template>
                  <template v-else>Sin opiniones</template>
                </span>
              </Link>
            </li>
          </ul>

          <div v-if="workshops.prev_page_url || workshops.next_page_url" class="flex justify-between gap-2">
            <Button v-if="workshops.prev_page_url" as-child variant="outline" class="min-h-11"><Link :href="workshops.prev_page_url">Anteriores</Link></Button>
            <Button v-if="workshops.next_page_url" as-child variant="outline" class="ml-auto min-h-11"><Link :href="workshops.next_page_url">Siguientes</Link></Button>
          </div>
        </div>
      </div>

      <p class="border-t border-border pt-6">
        ¿Tienes un taller?
        <Link :href="route('workshops.mine')" class="inline-flex min-h-11 items-center text-link underline">Date de alta</Link>
      </p>
    </div>
  </component>
</template>
