<script setup lang="ts">
import { computed } from 'vue'
import { formatDate, formatKm } from '@/lib/format'

const props = defineProps<{
  readings: { date: string; km: number; consistent: boolean }[]
}>()

const WIDTH = 600
const HEIGHT = 180
const PAD = 12

const points = computed(() => {
  const times = props.readings.map((reading) => new Date(reading.date).getTime())
  // La escala la marcan las lecturas buenas; las que no cuadran se quedan en el borde.
  const kms = props.readings.filter((reading) => reading.consistent).map((reading) => reading.km)
  const [minTime, maxTime] = [Math.min(...times), Math.max(...times)]
  const [minKm, maxKm] = [Math.min(...kms), Math.max(...kms)]

  return props.readings.map((reading, index) => ({
    ...reading,
    x: PAD + ((times[index] - minTime) / (maxTime - minTime || 1)) * (WIDTH - PAD * 2),
    y: HEIGHT - PAD - Math.min(1, Math.max(0, (reading.km - minKm) / (maxKm - minKm || 1))) * (HEIGHT - PAD * 2),
  }))
})

const line = computed(() =>
  points.value.filter((point) => point.consistent).map((point) => `${point.x},${point.y}`).join(' '),
)
</script>

<template>
  <figure v-if="new Set(readings.map((reading) => reading.date)).size > 1">
    <svg :viewBox="`0 0 ${WIDTH} ${HEIGHT}`" class="h-auto w-full" role="img" aria-label="Kilómetros a lo largo del tiempo">
      <line :x1="PAD" :x2="WIDTH - PAD" :y1="HEIGHT - PAD" :y2="HEIGHT - PAD" class="stroke-border" />
      <polyline :points="line" fill="none" class="stroke-primary" stroke-width="2.5" stroke-linejoin="round" />
      <circle
        v-for="(point, index) in points"
        :key="index"
        :cx="point.x"
        :cy="point.y"
        r="5"
        :class="point.consistent ? 'fill-primary' : 'fill-destructive'"
      >
        <title>{{ formatDate(point.date) }}: {{ formatKm(point.km) }}</title>
      </circle>
    </svg>
    <figcaption class="flex justify-between text-xs text-muted-foreground">
      <span>{{ formatDate(readings[0].date) }} · {{ formatKm(readings[0].km) }}</span>
      <span>{{ formatDate(readings[readings.length - 1].date) }} · {{ formatKm(readings[readings.length - 1].km) }}</span>
    </figcaption>
  </figure>
</template>
