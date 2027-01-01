<script setup lang="ts">
withDefaults(defineProps<{
  title?: string
  subtitle?: string
  level?: 'h1' | 'h2'
}>(), {
  level: 'h1',
})
</script>

<template>
  <header class="relative overflow-hidden rounded-b-[22px] bg-night px-4 pb-4 pt-3 text-night-fg md:px-8 md:pb-5 md:pt-4">
    <slot name="photo" />
    <div class="flex min-w-0 items-start gap-2">
      <div v-if="$slots.leading" class="shrink-0">
        <slot name="leading" />
      </div>
      <div class="min-w-0 flex-1">
        <slot name="title">
          <component :is="level" class="break-words text-[30px] font-extrabold leading-tight text-night-fg">
            {{ title }}
          </component>
        </slot>
        <p v-if="subtitle || $slots.subtitle" class="mt-1 text-base font-medium text-night-muted">
          <slot name="subtitle">{{ subtitle }}</slot>
        </p>
      </div>
      <div v-if="$slots.actions" class="flex shrink-0 items-center gap-1 text-night-link md:gap-2">
        <slot name="actions" />
      </div>
    </div>
    <slot />
  </header>
</template>
