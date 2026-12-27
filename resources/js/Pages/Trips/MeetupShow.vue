<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { CalendarPlus } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import CommentSection from '@/Components/CommentSection.vue'
import ForumPhotos from '@/Components/ForumPhotos.vue'
import PhotoPicker from '@/Components/PhotoPicker.vue'
import ReportButton from '@/Components/ReportButton.vue'
import RouteMap from '@/Components/RouteMap.vue'
import { Button } from '@/Components/ui/button'
import { formatDateTime } from '@/lib/trips'
import { useConfirm } from '@/Composables/useConfirm'

const props = defineProps<{
  meetup: {
    id: number
    title: string
    description: string
    place: string
    city: string
    starts_at: string
    max_attendees: number | null
    attendees_count: number
    attendees: string[]
    cancelled: boolean
    past: boolean
    mine: boolean
    going: boolean
    author: string
    photos: { id: number; url: string; mine?: boolean; hidden?: boolean }[]
    canUploadPhotos: boolean
    photosLeft: number
    photoLimit: number
    route: { id: number; title: string; points: [number, number][]; distance_km: number } | null
  }
  comments: {
    data: { id: number; body: string; author: string; author_url: string | null; created_at: string; mine: boolean; hidden: boolean }[]
    total: number
    prev_page_url: string | null
    next_page_url: string | null
  }
  canModerate: boolean
}>()

const full = computed(() => props.meetup.max_attendees !== null && props.meetup.attendees_count >= props.meetup.max_attendees)
const mapsUrl = computed(
  () => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${props.meetup.place}, ${props.meetup.city}`)}`,
)
const keep = { preserveScroll: true }
const attend = () => router.post(route('trips.meetups.attend', props.meetup.id), {}, keep)
const leave = () => router.delete(route('trips.meetups.leave', props.meetup.id), keep)
const { confirm } = useConfirm()

const cancel = async () => {
  const confirmed = await confirm({
    title: 'Cancelar quedada',
    message: '¿Cancelar la quedada? Avisaremos a los apuntados.',
    confirmLabel: 'Cancelar quedada',
    destructive: true,
  })
  if (!confirmed) return
  router.post(route('trips.meetups.cancel', props.meetup.id), {}, keep)
}

const photoForm = useForm({ photos: [] as File[] })
const photoError = computed(() => Object.entries(photoForm.errors).find(([field]) => field.startsWith('photos'))?.[1])

const uploadPhotos = () =>
  photoForm.post(route('trips.meetups.photos.store', props.meetup.id), {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => photoForm.reset(),
  })
</script>

<template>
  <Head :title="meetup.title" />

  <WebLayout>
    <template #header>{{ meetup.title }}</template>

    <div class="mx-auto max-w-3xl space-y-6">
      <Link :href="route('trips.meetups.index')" class="inline-flex min-h-10 w-fit items-center text-sm text-primary underline">Todas las quedadas</Link>

      <PageCard>
        <div class="space-y-4 pt-5">
          <p v-if="meetup.cancelled" class="rounded-lg border border-destructive p-3 font-medium text-destructive">Cancelada</p>
          <div>
            <p class="text-lg font-medium first-letter:uppercase">{{ formatDateTime(meetup.starts_at) }}</p>
            <p>
              {{ meetup.place }}, {{ meetup.city }} ·
              <a :href="mapsUrl" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center text-primary underline">Cómo llegar</a>
            </p>
            <p class="text-sm text-muted-foreground">Organiza {{ meetup.author }}</p>
            <div v-if="!meetup.cancelled" class="mt-2">
              <Button as-child variant="outline">
                <a :href="route('trips.meetups.ics', meetup.id)" download><CalendarPlus class="h-4 w-4" /> Añadir al calendario</a>
              </Button>
            </div>
          </div>
          <p class="whitespace-pre-line break-words leading-relaxed">{{ meetup.description }}</p>

          <div v-if="!meetup.cancelled && !meetup.past" class="flex flex-wrap items-center gap-3 [&_a]:inline-flex [&_a]:min-h-10 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-10 [&_button]:items-center">
            <Button v-if="meetup.going" variant="outline" @click="leave">No puedo ir</Button>
            <Button v-else :disabled="full" @click="attend">{{ full ? 'Completa' : 'Me apunto' }}</Button>
            <template v-if="meetup.mine">
              <Button as-child variant="ghost"><Link :href="route('trips.meetups.edit', meetup.id)">Editar</Link></Button>
              <Button variant="ghost" @click="cancel">Cancelar quedada</Button>
            </template>
            <span v-else class="text-sm text-muted-foreground"><ReportButton type="meetup" :id="meetup.id" /></span>
          </div>
        </div>
      </PageCard>

      <PageCard :title="`Apuntados: ${meetup.attendees_count}${meetup.max_attendees ? ` de ${meetup.max_attendees}` : ''}`">
        <p class="break-words">{{ meetup.attendees.join(', ') || 'Todavía nadie.' }}</p>
      </PageCard>

      <PageCard v-if="meetup.past || meetup.photos.length" title="Fotos de la quedada">
        <div class="space-y-4 pt-2">
          <ForumPhotos :photos="meetup.photos" :reportable="true" :can-moderate="canModerate" />
          <p v-if="!meetup.photos.length && !meetup.canUploadPhotos" class="text-sm text-muted-foreground">Nadie ha subido fotos de esta quedada.</p>
          <template v-if="meetup.canUploadPhotos">
            <p v-if="meetup.photosLeft === 0" class="text-sm text-muted-foreground">Ya has subido tus {{ meetup.photoLimit }} fotos.</p>
            <form v-else class="space-y-3 border-t border-border pt-4" @submit.prevent="uploadPhotos">
              <p class="text-sm text-muted-foreground">Puedes subir hasta {{ meetup.photoLimit }} fotos por persona. Te quedan {{ meetup.photosLeft }}.</p>
              <PhotoPicker v-model="photoForm.photos" :max="Math.min(meetup.photoLimit, meetup.photosLeft)" :error="photoError" />
              <Button type="submit" :disabled="photoForm.processing || !photoForm.photos.length">Subir fotos</Button>
            </form>
          </template>
        </div>
      </PageCard>

      <template v-if="meetup.route">
        <h2 class="text-xl font-semibold">
          <Link :href="route('trips.routes.show', meetup.route.id)" class="inline-flex min-h-10 items-center underline">{{ meetup.route.title }}</Link>
        </h2>
        <RouteMap :points="meetup.route.points" />
      </template>

      <CommentSection :commentable="{ type: 'meetup', id: meetup.id }" :comments="comments" :can-moderate="canModerate" />
    </div>
  </WebLayout>
</template>
