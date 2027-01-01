<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = withDefaults(defineProps<{
  href?: string | null
  type?: 'button' | 'submit'
  variant?: 'primary' | 'secondary'
  disabled?: boolean
}>(), {
  href: null,
  type: 'button',
  variant: 'primary',
  disabled: false,
})

const classes = computed(() => [
  'inline-flex min-h-14 w-full items-center justify-center gap-2 rounded-[10px] px-5 text-lg font-bold transition-colors',
  'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2',
  props.disabled ? 'pointer-events-none opacity-50' : '',
  props.variant === 'primary'
    ? 'bg-primary text-primary-foreground hover:bg-primary/90'
    : 'border-2 border-rule bg-card text-foreground hover:bg-accent',
])
</script>

<template>
  <Link v-if="href" :href="href" :class="classes">
    <slot />
  </Link>
  <button v-else :type="type" :disabled="disabled" :class="classes">
    <slot />
  </button>
</template>
