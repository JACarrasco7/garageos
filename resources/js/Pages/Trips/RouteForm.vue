<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import RouteMap from '@/Components/RouteMap.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const MAX_POINTS = 25

const props = defineProps<{
  trip?: { id: number; title: string; description: string | null; region: string; points: [number, number][] }
}>()

const form = useForm({
  title: props.trip?.title ?? '',
  region: props.trip?.region ?? '',
  description: props.trip?.description ?? '',
  points: props.trip?.points ?? ([] as [number, number][]),
})

const pointsError = computed(() => Object.entries(form.errors).find(([key]) => key.startsWith('points'))?.[1])

const add = (point: [number, number]) => {
  if (form.points.length < MAX_POINTS) form.points = [...form.points, point]
}
const move = (index: number, point: [number, number]) => (form.points = form.points.map((old, i) => (i === index ? point : old)))
const undo = () => (form.points = form.points.slice(0, -1))
const save = () => (props.trip ? form.put(route('trips.routes.update', props.trip.id)) : form.post(route('trips.routes.store')))
</script>

<template>
  <Head :title="trip ? 'Editar ruta' : 'Dibujar una ruta'" />

  <WebLayout>
    <template #header>{{ trip ? 'Editar ruta' : 'Dibujar una ruta' }}</template>

    <form class="mx-auto max-w-4xl space-y-6" @submit.prevent="save">
      <div class="space-y-2">
        <p class="text-sm">Toca el mapa para marcar el recorrido, en orden. Arrastra un punto para moverlo.</p>
        <RouteMap :points="form.points" editable @add="add" @move="move" />
        <div class="flex items-center justify-between text-sm">
          <span class="text-muted-foreground">{{ form.points.length }} de {{ MAX_POINTS }} puntos</span>
          <Button type="button" size="sm" variant="outline" :disabled="!form.points.length" @click="undo">Quitar el último</Button>
        </div>
        <p v-if="pointsError" class="text-sm text-destructive">{{ pointsError }}</p>
      </div>

      <PageCard>
        <div class="space-y-5 pt-5">
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="title">Nombre</Label>
              <Input id="title" v-model="form.title" maxlength="150" required />
              <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
            </div>
            <div class="space-y-2">
              <Label for="region">Zona</Label>
              <Input id="region" v-model="form.region" maxlength="100" placeholder="Sierra de Aracena, Huelva" required />
              <p v-if="form.errors.region" class="text-sm text-destructive">{{ form.errors.region }}</p>
            </div>
          </div>
          <div class="space-y-2">
            <Label for="description">Qué tiene de bueno</Label>
            <Textarea id="description" v-model="form.description" rows="5" maxlength="5000" placeholder="Firme, miradores, dónde parar a comer…" />
            <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
          </div>
          <div class="flex justify-end gap-3">
            <Button as-child variant="ghost"><Link :href="route('trips.routes.index')">Cancelar</Link></Button>
            <Button type="submit" :disabled="form.processing">Guardar ruta</Button>
          </div>
        </div>
      </PageCard>
    </form>
  </WebLayout>
</template>
