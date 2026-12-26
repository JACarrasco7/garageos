<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ plate: string }>()
// 1234BCD se lee mejor como en la chapa; las antiguas y extranjeras van tal cual.
const text = computed(() => props.plate.replace(/^(\d{4})([A-Z]{3})$/i, '$1 $2').toUpperCase())
</script>

<template>
  <span class="inline-flex shrink-0 items-stretch overflow-hidden rounded-[5px] border border-slate-400 bg-white align-middle font-display font-semibold leading-none text-slate-900">
    <span class="flex w-[1.1em] items-end justify-center bg-plate pb-1 text-[0.6em] text-white" aria-hidden="true">E</span>
    <span class="px-2 py-1 tracking-wide">{{ text }}</span>
  </span>
</template>
