<script setup lang="ts">
import { computed } from 'vue'
import { Check } from 'lucide-vue-next'
import { formatKm } from '@/lib/format'

const props = defineProps<{ date: string; km: number | null; verified?: boolean }>()
const day = computed(() => new Date(props.date.length === 10 ? `${props.date}T00:00:00` : props.date))
const month = computed(() => day.value.toLocaleDateString('es-ES', { day: 'numeric', month: 'short' }))
</script>

<template>
  <!-- El sello del libro de revisiones: cuándo y con cuántos kilómetros. -->
  <div class="flex w-24 shrink-0 flex-col items-center self-start rounded-lg border-2 border-primary/70 p-0.5 text-center text-primary">
    <div class="w-full rounded-[5px] border border-primary/40 px-1 py-1.5">
      <p class="font-display text-sm font-semibold leading-tight">{{ month }}</p>
      <p class="font-display text-xl font-bold leading-tight">{{ day.getFullYear() }}</p>
      <p v-if="km !== null" class="text-xs tabular-nums">{{ formatKm(km) }}</p>
      <p v-if="verified" class="mt-1 flex items-center justify-center gap-0.5 border-t border-primary/40 pt-1 text-[11px] font-semibold">
        <Check class="h-3 w-3" aria-hidden="true" /> Taller
      </p>
    </div>
  </div>
</template>
