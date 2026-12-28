<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

type RouteMapItem = { id: number; title: string; points: [number, number][] }
type Point = [number, number]

const props = defineProps<{ routes: RouteMapItem[] }>()

const SPAIN: Point = [40.2, -3.7]
const OVERVIEW_MAX_ZOOM = 9
const container = ref<HTMLElement | null>(null)
let map: any = null
let layer: any = null

const pin = L.divIcon({
  className: '',
  html: '<span style="display:block;height:20px;width:20px;border-radius:9999px;background:#1F4FBF;border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.45)"></span>',
  iconSize: [20, 20],
  iconAnchor: [10, 10],
})

const popup = (item: RouteMapItem) => {
  const box = document.createElement('div')
  box.className = 'space-y-1 text-sm'
  const title = document.createElement('p')
  title.className = 'font-medium text-foreground'
  title.textContent = item.title
  const link = document.createElement('a')
  link.className = 'text-primary underline'
  link.href = route('trips.routes.show', item.id)
  link.textContent = 'Ver ruta'
  box.append(title, link)

  return box
}

const starts = () => props.routes.flatMap((item) => {
  const start = item.points?.[0]
  return start ? [{ item, start }] : []
})

const draw = () => {
  layer.clearLayers()
  starts().forEach(({ item, start }) => {
    const marker = L.marker(start, { icon: pin, title: item.title, alt: item.title }).addTo(layer)
    marker.bindPopup(popup(item))
  })
}

const fit = () => {
  const points = starts().map(({ start }) => start)
  if (!points.length) {
    map.setView(SPAIN, 5)
    return
  }
  map.fitBounds(L.latLngBounds(points), { padding: [30, 30], maxZoom: OVERVIEW_MAX_ZOOM })
}

onMounted(() => {
  map = L.map(container.value, { scrollWheelZoom: false }).setView(SPAIN, 5)
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map)
  layer = L.layerGroup().addTo(map)
  draw()
  fit()
})

watch(
  () => props.routes,
  () => {
    draw()
    fit()
  },
  { deep: true },
)

onBeforeUnmount(() => map?.remove())
</script>

<template>
  <!-- z-0 deja el mapa por debajo del menú móvil. -->
  <div ref="container" class="relative z-0 h-72 w-full rounded-xl" role="application" aria-label="Mapa de rutas" />
</template>
