<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'

defineProps<{ current: 'meetups' | 'routes' }>()
</script>

<template>
  <nav class="flex gap-2" aria-label="Rutas y quedadas">
    <Button as-child size="sm" :variant="current === 'meetups' ? 'default' : 'outline'">
      <Link :href="route('trips.meetups.index')">Quedadas</Link>
    </Button>
    <Button as-child size="sm" :variant="current === 'routes' ? 'default' : 'outline'">
      <Link :href="route('trips.routes.index')">Rutas</Link>
    </Button>
  </nav>
</template>
