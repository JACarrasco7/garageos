<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { cn } from '@/lib/utils'

interface SegmentItem {
  label: string
  active?: boolean
  href?: string
  onClick?: () => void
}

const props = defineProps<{
  items: SegmentItem[]
  label: string
  class?: HTMLAttributes['class']
}>()

const isNavigation = computed(() => props.items.some((item) => item.href))

const segmentClass = (active?: boolean) =>
  cn(
    'inline-flex min-h-11 shrink-0 items-center justify-center whitespace-nowrap rounded-sm px-3 text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2',
    active ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground',
  )
</script>

<template>
  <component
    :is="isNavigation ? 'nav' : 'div'"
    :role="isNavigation ? undefined : 'group'"
    :aria-label="label"
    :class="cn('inline-flex max-w-full items-center gap-1 overflow-x-auto rounded-md bg-muted p-1 text-muted-foreground align-middle', props.class)"
  >
    <template v-for="item in items" :key="item.label">
      <Link
        v-if="item.href"
        :href="item.href"
        :aria-current="item.active ? 'page' : undefined"
        :class="segmentClass(item.active)"
      >
        {{ item.label }}
      </Link>
      <button
        v-else
        type="button"
        :aria-pressed="!!item.active"
        :class="segmentClass(item.active)"
        @click="item.onClick?.()"
      >
        {{ item.label }}
      </button>
    </template>
  </component>
</template>
