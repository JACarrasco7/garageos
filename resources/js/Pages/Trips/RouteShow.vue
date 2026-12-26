<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import ReportButton from '@/Components/ReportButton.vue'
import RouteMap from '@/Components/RouteMap.vue'
import { Button } from '@/Components/ui/button'
import { googleMapsUrl } from '@/lib/trips'

const props = defineProps<{
  trip: {
    id: number
    title: string
    description: string | null
    region: string
    points: [number, number][]
    distance_km: number
    author: string
    mine: boolean
  }
}>()

const remove = () => {
  if (window.confirm('¿Borrar esta ruta?')) router.delete(route('trips.routes.destroy', props.trip.id))
}
</script>

<template>
  <Head :title="trip.title" />

  <WebLayout>
    <template #header>{{ trip.title }}</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <Link :href="route('trips.routes.index')" class="block w-fit text-sm text-primary underline">Todas las rutas</Link>
      <RouteMap :points="trip.points" />

      <PageCard>
        <div class="space-y-4 pt-5">
          <p class="text-sm text-muted-foreground">
            {{ trip.region }} · unos {{ Math.round(trip.distance_km) }} km en línea recta entre puntos, algo más por carretera · {{ trip.author }}
          </p>
          <p v-if="trip.description" class="whitespace-pre-line break-words leading-relaxed">{{ trip.description }}</p>
          <div class="flex flex-wrap items-center gap-3">
            <Button as-child size="sm"><a :href="googleMapsUrl(trip.points)" target="_blank" rel="noopener">Abrir en Google Maps</a></Button>
            <Button as-child size="sm" variant="outline">
              <Link :href="route('trips.meetups.create', { route: trip.id })">Organizar una quedada</Link>
            </Button>
            <template v-if="trip.mine">
              <Button as-child size="sm" variant="ghost"><Link :href="route('trips.routes.edit', trip.id)">Editar</Link></Button>
              <Button size="sm" variant="ghost" @click="remove">Borrar</Button>
            </template>
            <span v-else class="text-sm text-muted-foreground"><ReportButton type="route" :id="trip.id" /></span>
          </div>
        </div>
      </PageCard>
    </div>
  </WebLayout>
</template>
