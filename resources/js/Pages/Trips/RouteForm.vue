<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import PageCard from '@/Components/PageCard.vue'
import RouteMap from '@/Components/RouteMap.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { GPX_MAX_BYTES, GpxImportError, MAX_GPX_POINTS, gpxName, parseGpx, reducePoints } from '@/lib/gpx'
import { MAX_ROUTE_TITLE_LENGTH } from '@/lib/trips'

const props = defineProps<{
  trip?: { id: number; title: string; description: string | null; region: string; points: [number, number][]; tags: string[] }
  tagOptions: string[]
}>()

const form = useForm({
  title: props.trip?.title ?? '',
  region: props.trip?.region ?? '',
  description: props.trip?.description ?? '',
  points: props.trip?.points ?? ([] as [number, number][]),
  tags: props.trip?.tags ?? ([] as string[]),
})

const mapRef = ref<InstanceType<typeof RouteMap> | null>(null)
const gpxInput = ref<HTMLInputElement | null>(null)
const gpxError = ref('')
const gpxNotice = ref('')

const pointsError = computed(() => Object.entries(form.errors).find(([key]) => key === 'points' || key.startsWith('points.'))?.[1])
const tagsError = computed(() => Object.entries(form.errors).find(([key]) => key === 'tags' || key.startsWith('tags.'))?.[1])

const add = (point: [number, number]) => {
  if (form.points.length < MAX_GPX_POINTS) form.points = [...form.points, point]
}
const move = (index: number, point: [number, number]) => (form.points = form.points.map((old, i) => (i === index ? point : old)))
const undo = () => (form.points = form.points.slice(0, -1))
const save = () => (props.trip ? form.put(route('trips.routes.update', props.trip.id)) : form.post(route('trips.routes.store')))

const toggleTag = (tag: string) => {
  form.tags = form.tags.includes(tag) ? form.tags.filter((item) => item !== tag) : [...form.tags, tag]
}

const importGpx = async (event: Event) => {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  gpxError.value = ''
  gpxNotice.value = ''
  if (!file) return

  try {
    if (file.size > GPX_MAX_BYTES) throw new GpxImportError('El GPX es demasiado grande (máximo 5 MB).')
    const content = await file.text()
    const parsed = parseGpx(content)
    const points = reducePoints(parsed, MAX_GPX_POINTS)
    form.points = points
    if (!form.title.trim()) {
      const name = gpxName(content, MAX_ROUTE_TITLE_LENGTH)
      if (name) form.title = name
    }
    form.clearErrors('points')
    await nextTick()
    mapRef.value?.fit()
    gpxNotice.value = parsed.length > points.length
      ? `GPX importado: se han usado ${points.length} de ${parsed.length} puntos.`
      : `GPX importado con ${points.length} puntos.`
  } catch (error) {
    gpxError.value = error instanceof GpxImportError
      ? error.message
      : 'No se pudo leer el archivo. Comprueba que sea un GPX válido.'
  } finally {
    input.value = ''
  }
}
</script>

<template>
  <Head :title="trip ? 'Editar ruta' : 'Dibujar una ruta'" />

  <WebLayout>
    <template #header>{{ trip ? 'Editar ruta' : 'Dibujar una ruta' }}</template>

    <form class="mx-auto max-w-4xl space-y-6" @submit.prevent="save">
      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="text-sm">Toca el mapa para marcar el recorrido, en orden. Arrastra un punto para moverlo o importa un GPX.</p>
          <div>
            <input
              id="gpx-file"
              ref="gpxInput"
              type="file"
              accept=".gpx,application/gpx+xml,application/xml,text/xml"
              class="sr-only"
              @change="importGpx"
            />
            <Button type="button" size="sm" variant="outline" class="min-h-11" @click="gpxInput?.click()">Importar GPX</Button>
          </div>
        </div>
        <RouteMap ref="mapRef" :points="form.points" editable @add="add" @move="move" />
        <div class="flex items-center justify-between text-sm">
          <span class="text-muted-foreground">{{ form.points.length }} de {{ MAX_GPX_POINTS }} puntos</span>
          <Button type="button" size="sm" variant="outline" class="min-h-11" :disabled="!form.points.length" @click="undo">Quitar el último</Button>
        </div>
        <p v-if="gpxError || pointsError" class="text-sm text-destructive" role="alert">{{ gpxError || pointsError }}</p>
        <p v-else-if="gpxNotice" class="text-sm text-muted-foreground" role="status">{{ gpxNotice }}</p>
      </div>

      <PageCard>
        <div class="space-y-5 pt-5">
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="title">Nombre</Label>
              <Input id="title" v-model="form.title" :maxlength="MAX_ROUTE_TITLE_LENGTH" required class="h-11" />
              <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
            </div>
            <div class="space-y-2">
              <Label for="region">Zona</Label>
              <Input id="region" v-model="form.region" maxlength="100" placeholder="Sierra de Aracena, Huelva" required class="h-11" />
              <p v-if="form.errors.region" class="text-sm text-destructive">{{ form.errors.region }}</p>
            </div>
          </div>
          <div class="space-y-2">
            <Label for="description">Qué tiene de bueno</Label>
            <Textarea id="description" v-model="form.description" rows="5" maxlength="5000" placeholder="Firme, miradores, dónde parar a comer…" />
            <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
          </div>
          <div class="space-y-2">
            <Label>Etiquetas (opcional)</Label>
            <div class="flex flex-wrap gap-2" role="group" aria-label="Etiquetas de la ruta">
              <Button
                v-for="tag in tagOptions"
                :key="tag"
                type="button"
                size="sm"
                class="min-h-11"
                :variant="form.tags.includes(tag) ? 'default' : 'outline'"
                :aria-pressed="form.tags.includes(tag)"
                @click="toggleTag(tag)"
              >
                {{ tag }}
              </Button>
            </div>
            <p v-if="tagsError" class="text-sm text-destructive">{{ tagsError }}</p>
          </div>
        </div>
      </PageCard>

      <div class="sticky bottom-[4.5rem] z-30 -mx-4 flex items-center gap-3 border-t border-border bg-card px-4 py-3 pr-20 shadow-lg md:static md:mx-0 md:justify-end md:border-0 md:bg-transparent md:p-0 md:pr-0 md:shadow-none">
        <BigButton type="submit" :disabled="form.processing">Guardar ruta</BigButton>
      </div>
      <p class="text-center">
        <Link :href="route('trips.routes.index')" class="inline-flex min-h-11 items-center text-[15px] text-link underline">Cancelar</Link>
      </p>
    </form>
  </WebLayout>
</template>
