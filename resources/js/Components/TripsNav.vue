<script setup lang="ts">
import { computed } from 'vue'
import SegmentedTabs from '@/Components/SegmentedTabs.vue'

const props = defineProps<{ current: 'meetups' | 'routes' }>()

const items = computed(() => [
  { label: 'Quedadas', href: route('trips.meetups.index'), active: props.current === 'meetups' },
  { label: 'Rutas', href: route('trips.routes.index'), active: props.current === 'routes' },
])
</script>

<template>
  <SegmentedTabs label="Rutas y quedadas" :items="items" />
</template>
