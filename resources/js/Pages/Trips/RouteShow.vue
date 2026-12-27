<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { Bookmark, Download, ThumbsUp } from 'lucide-vue-next'
import PublicLayout from '@/layouts/PublicLayout.vue'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import CommentSection from '@/Components/CommentSection.vue'
import ReportButton from '@/Components/ReportButton.vue'
import RouteMap from '@/Components/RouteMap.vue'
import ShareButtons from '@/Components/ShareButtons.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { googleMapsUrl } from '@/lib/trips'
import { useConfirm } from '@/Composables/useConfirm'

const props = defineProps<{
  trip: {
    id: number
    title: string
    description: string | null
    shareable: boolean
    region: string
    points: [number, number][]
    distance_km: number
    tags: string[]
    author: string | null
    author_id: number | null
    recommendations: number
    mine: boolean
    saved: boolean
    recommended: boolean
  }
  comments: {
    data: { id: number; body: string; author: string; author_url: string | null; created_at: string; mine: boolean; hidden: boolean }[]
    total: number
    prev_page_url: string | null
    next_page_url: string | null
  }
  canModerate: boolean
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))
const mark = (kind: 'saved' | 'recommended') =>
  router.post(route('trips.routes.mark', props.trip.id), { kind }, { preserveScroll: true, preserveState: true })

const { confirm } = useConfirm()

const remove = async () => {
  const confirmed = await confirm({
    title: 'Borrar ruta',
    message: '¿Borrar esta ruta?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('trips.routes.destroy', props.trip.id))
}
</script>

<template>
  <Head :title="trip.title" />

  <component :is="layout">
    <template #header>{{ trip.title }}</template>

    <div class="mx-auto max-w-4xl space-y-6" :class="{ 'px-4 py-6': !loggedIn }">
      <h1 v-if="!loggedIn" class="break-words text-3xl font-bold">{{ trip.title }}</h1>
      <Link v-else :href="route('trips.routes.index')" class="inline-flex min-h-10 w-fit items-center text-sm text-primary underline">Todas las rutas</Link>
      <RouteMap :points="trip.points" />

      <PageCard>
        <div class="space-y-4 pt-5">
          <p class="text-sm text-muted-foreground">
            {{ trip.region }} · unos {{ Math.round(trip.distance_km) }} km en línea recta entre puntos, algo más por carretera<template v-if="trip.author"> · <Link v-if="trip.author_id" :href="route('profile.show', trip.author_id)" class="underline">{{ trip.author }}</Link><template v-else>{{ trip.author }}</template></template>
            <template v-if="trip.recommendations"> · {{ trip.recommendations === 1 ? 'La recomienda 1 persona' : `La recomiendan ${trip.recommendations} personas` }}</template>
          </p>
          <div v-if="trip.tags.length" class="flex flex-wrap gap-1.5">
            <Badge v-for="tag in trip.tags" :key="tag" variant="secondary">{{ tag }}</Badge>
          </div>
          <p v-if="trip.description" class="whitespace-pre-line break-words leading-relaxed">{{ trip.description }}</p>
          <div class="flex flex-wrap items-center gap-3 [&_a]:inline-flex [&_a]:min-h-10 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-10 [&_button]:items-center">
            <Button as-child size="sm"><a :href="googleMapsUrl(trip.points)" target="_blank" rel="noopener">Abrir en Google Maps</a></Button>
            <Button v-if="trip.shareable" as-child size="sm" variant="outline">
              <a :href="route('trips.routes.gpx', trip.id)" download><Download class="h-4 w-4" /> Descargar GPX</a>
            </Button>
            <ShareButtons v-if="trip.shareable" :url="route('trips.routes.show', trip.id)" :title="trip.title" />
            <template v-if="loggedIn">
              <Button size="sm" :variant="trip.saved ? 'default' : 'outline'" :aria-pressed="trip.saved" @click="mark('saved')">
                <Bookmark class="h-4 w-4" /> {{ trip.saved ? 'Guardada' : 'Guardar' }}
              </Button>
              <Button v-if="!trip.mine" size="sm" :variant="trip.recommended ? 'default' : 'outline'" :aria-pressed="trip.recommended" @click="mark('recommended')">
                <ThumbsUp class="h-4 w-4" /> La recomiendo
              </Button>
            </template>
            <Button v-if="loggedIn" as-child size="sm" variant="outline">
              <Link :href="route('trips.meetups.create', { route: trip.id })">Organizar una quedada</Link>
            </Button>
            <template v-if="trip.mine">
              <Button as-child size="sm" variant="ghost"><Link :href="route('trips.routes.edit', trip.id)">Editar</Link></Button>
              <Button size="sm" variant="ghost" @click="remove">Borrar</Button>
            </template>
            <span v-else-if="loggedIn" class="text-sm text-muted-foreground"><ReportButton type="route" :id="trip.id" /></span>
          </div>
        </div>
      </PageCard>

      <CommentSection :commentable="{ type: 'route', id: trip.id }" :comments="comments" :can-moderate="canModerate" />
    </div>
  </component>
</template>
