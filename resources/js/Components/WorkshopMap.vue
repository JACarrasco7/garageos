<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

export type Place = { id?: number; name: string; city?: string | null; lat: number; lng: number; attribution?: string | null }

const props = withDefaults(defineProps<{ places: Place[]; editable?: boolean; linked?: boolean; heightClass?: string }>(), {
  heightClass: 'h-72',
})
const emit = defineEmits<{ pick: [lat: number, lng: number] }>()

const container = ref<HTMLElement | null>(null)
let map: any = null
let layer: any = null

const round = (value: number) => Math.round(value * 1e6) / 1e6
const pin = L.divIcon({
  className: '',
  html: '<span style="display:block;height:20px;width:20px;border-radius:9999px;background:#1F4FBF;border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.45)"></span>',
  iconSize: [20, 20],
  iconAnchor: [10, 10],
})

const draw = () => {
  layer.clearLayers()
  props.places.forEach((place) => {
    const marker = L.marker([place.lat, place.lng], { icon: pin, title: place.name, alt: place.name }).addTo(layer)
    if (place.attribution) {
      marker.bindTooltip(`${place.name} · Datos de ${place.attribution}`, { direction: 'top' })
    }
    if (props.linked && place.id) {
      marker.on('click', () => router.visit(route('workshops.public.show', place.id)))
    }
  })
}

const attributions = computed(() => [
  ...new Set(props.places.map((place) => place.attribution).filter((value): value is string => Boolean(value))),
])
const fit = () => {
  if (!props.places.length) return
  map.fitBounds(L.latLngBounds(props.places.map((place) => [place.lat, place.lng])), { padding: [30, 30], maxZoom: 15 })
}

onMounted(() => {
  map = L.map(container.value, { scrollWheelZoom: false }).setView([40.2, -3.7], 5)
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map)
  layer = L.layerGroup().addTo(map)
  draw()
  fit()
  if (props.editable) map.on('click', (event: any) => emit('pick', round(event.latlng.lat), round(event.latlng.lng)))
})

// Al marcar el sitio no se reencuadra: movería el mapa bajo el dedo.
watch(
  () => props.places,
  () => {
    draw()
    if (!props.editable) fit()
  },
  { deep: true },
)
onBeforeUnmount(() => map?.remove())
</script>

<template>
  <div>
    <!-- z-0 deja el mapa por debajo del menú móvil. -->
    <div ref="container" :class="['relative z-0 w-full rounded-xl', props.heightClass]" role="application" aria-label="Mapa de talleres" />
    <p v-if="attributions.length" class="mt-1 text-xs text-muted-foreground">Datos de {{ attributions.join(', ') }}</p>
  </div>
</template>
