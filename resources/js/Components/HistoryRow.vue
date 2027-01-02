<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { formatDateWords, formatNumber } from '@/lib/format'

defineProps<{
  title: string
  date?: string | null
  km?: number | null
  invoice?: boolean
  amount?: string | null
  note?: string | null
  attribution?: string | null
  href?: string | null
}>()
</script>

<template>
  <li class="flex items-start justify-between gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0">
    <component :is="href ? Link : 'div'" :href="href ?? undefined" class="min-w-0 flex-1">
      <p class="text-[17px] font-bold leading-snug text-foreground">{{ title }}</p>
      <p class="mt-0.5 text-[15px] text-muted-foreground">
        <template v-if="km !== null && km !== undefined">
          <span class="font-bold text-link">km {{ formatNumber(km) }}</span>
          <template v-if="date">, </template>
        </template>
        <template v-if="date">{{ formatDateWords(date) }}</template>
        <template v-if="invoice">, con factura</template>
      </p>
      <p v-if="note" class="text-[15px] text-muted-foreground">{{ note }}</p>
      <p v-if="attribution" class="text-[15px] text-muted-foreground">Apuntado por {{ attribution }}</p>
      <slot />
    </component>
    <div v-if="amount || $slots.actions" class="shrink-0 text-right">
      <p v-if="amount" class="text-[15px] font-bold tabular-nums text-foreground">{{ amount }}</p>
      <div v-if="$slots.actions" class="mt-1 flex items-center justify-end gap-1">
        <slot name="actions" />
      </div>
    </div>
  </li>
</template>
