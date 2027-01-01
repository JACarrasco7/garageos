<script setup lang="ts">
import { computed } from 'vue'
import { formatKm } from '@/lib/format'
import {
  gaugeNeedle,
  gaugeProgressPath,
  gaugeTrackPath,
  oilProgress,
  oilRemainingKm,
  type OilInterval,
} from '@/lib/vehicleHero'

const props = withDefaults(defineProps<{
  km: number
  oil?: OilInterval | null
}>(), {
  oil: null,
})

const trackPath = gaugeTrackPath()
const progress = computed(() => oilProgress(props.km, props.oil))
const progressPath = computed(() => gaugeProgressPath(progress.value))
const needle = computed(() => gaugeNeedle(progress.value))

const oilText = computed(() => {
  const remaining = oilRemainingKm(props.km, props.oil)
  if (remaining === null) return null
  if (remaining > 0) return `Aceite en ${formatKm(remaining)}`
  if (remaining === 0) return 'Aceite: toca cambiarlo'
  return `Aceite vencido hace ${formatKm(Math.abs(remaining))}`
})

const kmLabel = computed(() => props.km.toLocaleString('es-ES'))
const ariaLabel = computed(() => {
  const parts = [`Kilómetros: ${formatKm(props.km)}`]
  if (oilText.value) parts.push(oilText.value)
  return parts.join('. ')
})
</script>

<template>
  <div role="img" :aria-label="ariaLabel">
    <div class="relative mx-auto w-full max-w-[300px]">
      <svg viewBox="0 0 280 192" class="block h-auto w-full" aria-hidden="true">
        <path :d="trackPath" fill="none" class="stroke-night-track" stroke-width="18" stroke-linecap="round" />
        <path
          v-if="progressPath"
          :d="progressPath"
          fill="none"
          class="stroke-progress"
          stroke-width="18"
          stroke-linecap="round"
        />
        <line
          v-if="needle"
          :x1="needle.from.x"
          :y1="needle.from.y"
          :x2="needle.to.x"
          :y2="needle.to.y"
          class="stroke-needle"
          stroke-width="6"
          stroke-linecap="round"
        />
      </svg>
      <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center pb-3" aria-hidden="true">
        <span class="text-sm text-night-muted">Kilómetros</span>
        <span class="text-[44px] font-extrabold leading-none tabular-nums">{{ kmLabel }}</span>
        <span v-if="oilText" class="mt-1 text-sm text-night-muted">{{ oilText }}</span>
      </div>
    </div>
  </div>
</template>
