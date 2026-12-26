<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import TripsNav from '@/Components/TripsNav.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

const props = defineProps<{
  routes: { id: number; title: string; region: string; distance_km: number; author: string; recommendations: number }[]
  search: string | null
  onlySaved: boolean
}>()

const query = ref(props.search ?? '')
const find = (saved = props.onlySaved) =>
  router.get(
    route('trips.routes.index'),
    { ...(query.value && { search: query.value }), ...(saved && { saved: 1 }) },
    { preserveState: true },
  )
</script>

<template>
  <Head title="Rutas" />

  <WebLayout>
    <template #header>Rutas</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <TripsNav current="routes" />
        <Button as-child size="sm"><Link :href="route('trips.routes.create')">Dibujar una ruta</Link></Button>
      </div>

      <form class="flex items-end gap-2" @submit.prevent="find()">
        <div class="flex-1 space-y-1">
          <Label for="search">Buscar por nombre o zona</Label>
          <Input id="search" v-model="query" type="search" maxlength="100" />
        </div>
        <Button type="submit" variant="outline">Buscar</Button>
        <Button type="button" :variant="onlySaved ? 'default' : 'outline'" :aria-pressed="onlySaved" @click="find(!onlySaved)">Guardadas</Button>
      </form>

      <PageCard>
        <p v-if="!routes.length" class="py-10 text-center text-muted-foreground">
          {{ onlySaved ? 'No tienes rutas guardadas.' : 'No hay rutas por aquí. Comparte la carretera que más te gusta.' }}
        </p>
        <ul v-else class="divide-y divide-border pt-2">
          <li v-for="item in routes" :key="item.id">
            <Link :href="route('trips.routes.show', item.id)" class="flex justify-between gap-4 py-4">
              <span>
                <span class="block font-medium text-foreground">{{ item.title }}</span>
                <span class="block text-sm text-muted-foreground">{{ item.region }} · {{ item.author }}<template v-if="item.recommendations"> · {{ item.recommendations }} {{ item.recommendations === 1 ? 'recomendación' : 'recomendaciones' }}</template></span>
              </span>
              <span class="shrink-0 text-sm text-muted-foreground">unos {{ Math.round(item.distance_km) }} km</span>
            </Link>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
