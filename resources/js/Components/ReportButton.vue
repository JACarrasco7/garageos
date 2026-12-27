<script setup lang="ts">
import { router } from '@inertiajs/vue3'

const props = defineProps<{ type: 'topic' | 'reply' | 'route' | 'meetup' | 'car' | 'review'; id: number }>()

const report = () => {
  const reason = window.prompt('¿Qué pasa con este contenido?')?.trim()
  if (reason) {
    router.post(route('community.reports.store'), { type: props.type, id: props.id, reason }, { preserveScroll: true, preserveState: true })
  }
}
</script>

<template>
  <button type="button" class="underline" @click="report">Denunciar</button>
</template>
