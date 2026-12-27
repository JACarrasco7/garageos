<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

type Point = [number, number]

const props = defineProps<{ points: Point[]; editable?: boolean }>()
const emit = defineEmits<{ add: [point: Point]; move: [index: number, point: Point] }>()

const SPAIN: Point = [40.2, -3.7]
const container = ref<HTMLElement | null>(null)
let map: any = null
let layer: any = null

const round = (value: number) => Math.round(value * 1e5) / 1e5
const label = (index: number) =>
  L.divIcon({
    className: '',
    html: `<span style="display:flex;height:26px;width:26px;align-items:center;justify-content:center;border-radius:9999px;background:#1F4FBF;color:#fff;border:2px solid #fff;font:600 12px sans-serif;box-shadow:0 1px 4px rgba(0,0,0,.4)">${index + 1}</span>`,
    iconSize: [26, 26],
    iconAnchor: [13, 13],
  })

const draw = () => {
  layer.clearLayers()
  if (props.points.length > 1) L.polyline(props.points, { color: '#1F4FBF', weight: 4 }).addTo(layer)
  props.points.forEach((point, index) => {
    const marker = L.marker(point, { icon: label(index), draggable: props.editable, keyboard: false }).addTo(layer)
    marker.on('dragend', () => {
      const { lat, lng } = marker.getLatLng()
      emit('move', index, [round(lat), round(lng)])
    })
  })
}

onMounted(() => {
  map = L.map(container.value, { scrollWheelZoom: Boolean(props.editable) }).setView(SPAIN, 5)
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map)
  layer = L.layerGroup().addTo(map)
  draw()
  fit()
  if (props.editable) map.on('click', (event: any) => emit('add', [round(event.latlng.lat), round(event.latlng.lng)]))
})

const fit = () => {
  if (!map || !props.points.length) return
  map.fitBounds(L.latLngBounds(props.points), { padding: [30, 30], maxZoom: 14 })
}

watch(() => props.points, draw, { deep: true })
onBeforeUnmount(() => map?.remove())
defineExpose({ fit })
</script>

<template>
  <!-- z-0 deja el mapa por debajo del menú móvil. -->
  <div ref="container" class="relative z-0 h-96 w-full rounded-xl" role="application" aria-label="Mapa de la ruta" />
</template>
