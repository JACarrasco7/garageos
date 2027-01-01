<script setup lang="ts">
withDefaults(defineProps<{
  title?: string
  clickable?: boolean
}>(), {
  clickable: false,
})

const emit = defineEmits<{ click: [] }>()
</script>

<template>
  <component
    :is="clickable ? 'button' : 'div'"
    :type="clickable ? 'button' : undefined"
    class="flex w-full items-center justify-between gap-3 rounded-[10px] bg-itv px-4 py-3 text-left text-itv-fg"
    @click="clickable && emit('click')"
  >
    <div class="min-w-0 flex-1">
      <p v-if="title" class="text-sm font-extrabold uppercase tracking-wide">{{ title }}</p>
      <div class="mt-0.5 text-[15px] font-semibold">
        <slot />
      </div>
    </div>
    <div v-if="$slots.value" class="shrink-0 text-right text-[28px] font-extrabold leading-none">
      <slot name="value" />
    </div>
  </component>
</template>
