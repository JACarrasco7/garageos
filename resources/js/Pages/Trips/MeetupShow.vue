<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { CalendarPlus } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import PageCard from '@/Components/PageCard.vue'
import CommentSection from '@/Components/CommentSection.vue'
import ForumPhotos from '@/Components/ForumPhotos.vue'
import PhotoPicker from '@/Components/PhotoPicker.vue'
import ReportButton from '@/Components/ReportButton.vue'
import RouteMap from '@/Components/RouteMap.vue'
import ShareButtons from '@/Components/ShareButtons.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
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
    attendees: { name: string; car: { id: number; name: string; url: string } | null }[]
    carsGoing: { id: number; name: string; url: string }[]
    myCars: { id: number; name: string }[]
    myCarId: number | null
    publishCarUrl: string | null
    cancelled: boolean
    shareable: boolean
    share_text: string
    full: boolean
    past: boolean
    mine: boolean
    going: boolean
    waitlisted: boolean
    waitlist_count: number
    waitlist_position: number | null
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

const full = computed(() => props.meetup.full)
const mapsUrl = computed(
  () => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${props.meetup.place}, ${props.meetup.city}`)}`,
)
const keep = { preserveScroll: true }
const attend = () => router.post(route('trips.meetups.attend', props.meetup.id), {}, keep)
const leave = () => router.delete(route('trips.meetups.leave', props.meetup.id), keep)
const { confirm } = useConfirm()

const carForm = useForm({ club_car_id: props.meetup.myCarId })
const carError = computed(() => carForm.errors.club_car_id)
const chooseCar = (event: Event) => {
  const value = (event.target as HTMLSelectElement).value
  carForm.club_car_id = value ? Number(value) : null
  carForm.post(route('trips.meetups.attend', props.meetup.id), { preserveScroll: true, preserveState: true })
}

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
      <Link :href="route('trips.meetups.index')" class="inline-flex min-h-11 w-fit items-center text-sm text-link underline">Todas las quedadas</Link>

      <PageCard>
        <div class="space-y-4 pt-5">
          <p v-if="meetup.cancelled" class="rounded-lg border border-destructive p-3 font-medium text-destructive">Cancelada</p>
          <div>
            <p class="text-lg font-medium first-letter:uppercase">{{ formatDateTime(meetup.starts_at) }}</p>
            <p>
              {{ meetup.place }}, {{ meetup.city }} ·
              <a :href="mapsUrl" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-link underline">Cómo llegar</a>
            </p>
            <p class="text-[15px] text-muted-foreground">Organiza {{ meetup.author }}</p>
            <div v-if="!meetup.cancelled" class="mt-2 flex flex-wrap items-center gap-3 [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-11 [&_button]:items-center">
              <Button as-child variant="outline" class="min-h-11">
                <a :href="route('trips.meetups.ics', meetup.id)" download><CalendarPlus class="h-4 w-4" /> Añadir al calendario</a>
              </Button>
              <ShareButtons
                v-if="meetup.shareable"
                :url="route('trips.meetups.show', meetup.id)"
                :title="meetup.title"
                :text="meetup.share_text"
              />
            </div>
          </div>
          <p class="whitespace-pre-line break-words leading-relaxed">{{ meetup.description }}</p>

          <div v-if="!meetup.cancelled && !meetup.past" class="space-y-3">
            <BigButton v-if="meetup.going" variant="secondary" @click="leave">No puedo ir</BigButton>
            <template v-else-if="meetup.waitlisted">
              <p class="text-[15px] text-muted-foreground">
                Estás en la lista de espera, en el puesto {{ meetup.waitlist_position }}. Te avisamos si queda una plaza libre.
              </p>
              <BigButton variant="secondary" @click="leave">Salir de la lista de espera</BigButton>
            </template>
            <BigButton v-else-if="full" variant="secondary" @click="attend">Apuntarme a la lista de espera</BigButton>
            <BigButton v-else @click="attend">Me apunto</BigButton>
            <div class="flex flex-wrap items-center gap-3 [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-11 [&_button]:items-center">
              <template v-if="meetup.mine">
                <Button as-child variant="ghost"><Link :href="route('trips.meetups.edit', meetup.id)">Editar</Link></Button>
                <Button variant="ghost" @click="cancel">Cancelar quedada</Button>
              </template>
              <span v-else class="text-sm text-muted-foreground"><ReportButton type="meetup" :id="meetup.id" /></span>
            </div>
          </div>

          <div v-if="(meetup.going || meetup.waitlisted) && !meetup.cancelled && !meetup.past" class="space-y-2">
            <template v-if="meetup.myCars.length">
              <Label for="club_car">¿Con qué coche vas?</Label>
              <select
                id="club_car"
                :value="meetup.myCarId ?? ''"
                :disabled="carForm.processing"
                class="h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                @change="chooseCar"
              >
                <option value="">Sin decir coche</option>
                <option v-for="car in meetup.myCars" :key="car.id" :value="car.id">{{ car.name }}</option>
              </select>
              <p v-if="carError" class="text-sm text-destructive">{{ carError }}</p>
            </template>
            <p v-else-if="meetup.publishCarUrl" class="text-sm text-muted-foreground">
              ¿Quieres decir con qué coche vas?
              <Link :href="meetup.publishCarUrl" class="text-primary underline">Publica uno en el club</Link>
            </p>
          </div>
        </div>
      </PageCard>

      <PageCard :title="`Apuntados: ${meetup.attendees_count}${meetup.max_attendees ? ` de ${meetup.max_attendees}` : ''}`">
        <div class="space-y-2">
          <p v-if="meetup.waitlist_count" class="text-sm text-muted-foreground">
            Lista de espera: {{ meetup.waitlist_count }} {{ meetup.waitlist_count === 1 ? 'persona' : 'personas' }}.
          </p>
          <p v-if="meetup.carsGoing.length" class="text-sm text-muted-foreground">
            Coches que van:
            <template v-for="(car, index) in meetup.carsGoing" :key="car.id">
              <span v-if="index">, </span>
              <Link :href="car.url" class="text-primary underline">{{ car.name }}</Link>
            </template>
          </p>
          <ul v-if="meetup.attendees.length">
            <li
              v-for="(person, index) in meetup.attendees"
              :key="index"
              class="flex min-h-11 flex-wrap items-center gap-x-2 border-t border-rule-soft py-3 text-[15px] first:border-t-2 first:border-rule first:pt-3"
            >
              <span class="font-bold text-foreground">{{ person.name }}</span>
              <template v-if="person.car">
                <Link :href="person.car.url" class="inline-flex min-h-11 items-center text-link underline">{{ person.car.name }}</Link>
              </template>
            </li>
          </ul>
          <p v-else>Todavía nadie.</p>
        </div>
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
              <Button type="submit" class="min-h-11" :disabled="photoForm.processing || !photoForm.photos.length">Subir fotos</Button>
            </form>
          </template>
        </div>
      </PageCard>

      <template v-if="meetup.route">
        <h2 class="text-xl font-semibold">
          <Link :href="route('trips.routes.show', meetup.route.id)" class="inline-flex min-h-11 items-center text-link underline">{{ meetup.route.title }}</Link>
        </h2>
        <RouteMap :points="meetup.route.points" />
      </template>

      <CommentSection :commentable="{ type: 'meetup', id: meetup.id }" :comments="comments" :can-moderate="canModerate" />
    </div>
  </WebLayout>
</template>
