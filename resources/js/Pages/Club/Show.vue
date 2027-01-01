<script setup lang="ts">
import { computed, ref } from 'vue'
import type { ComponentPublicInstance } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Heart } from 'lucide-vue-next'
import CommentSection from '@/Components/CommentSection.vue'
import PageCard from '@/Components/PageCard.vue'
import PhotoViewer from '@/Components/PhotoViewer.vue'
import ReportButton from '@/Components/ReportButton.vue'
import { Button } from '@/Components/ui/button'
import WebLayout from '@/layouts/WebLayout.vue'
import { fuelTypes } from '@/lib/vehicle'
import { useConfirm } from '@/Composables/useConfirm'

const props = defineProps<{
  car: {
    id: number
    vehicle_id: number | null
    name: string
    version: string | null
    brand: string
    year: number
    fuel_type: string
    power_hp: number | null
    body: string | null
    author: string
    author_id: number
    photos: string[]
    mods: { id: number; title: string; description: string | null; year: number }[]
    likes: number
    liked: boolean
    mine: boolean
    hidden: boolean
  }
  comments: {
    data: { id: number; body: string; author: string; author_url: string | null; created_at: string; mine: boolean; hidden: boolean }[]
    total: number
    prev_page_url: string | null
    next_page_url: string | null
  }
  canModerate: boolean
}>()

const current = ref(0)
const thumbRefs = ref<HTMLButtonElement[]>([])
const viewer = ref<InstanceType<typeof PhotoViewer> | null>(null)
const viewerPhotos = computed(() =>
  props.car.photos.map((url, index) => ({
    url,
    alt: `${props.car.name}, foto ${index + 1} de ${props.car.photos.length}`,
  })),
)
const openPhoto = (event: MouseEvent) => viewer.value?.open(current.value, event.currentTarget as HTMLElement)
const keep = { preserveScroll: true, preserveState: true }
const like = () => router.post(route('club.like', props.car.id), {}, keep)
const setHidden = (hidden: boolean) => router.put(route('community.visibility', { type: 'car', id: props.car.id }), { hidden }, keep)

const setThumbRef = (el: Element | ComponentPublicInstance | null, index: number) => {
  if (el instanceof HTMLButtonElement) thumbRefs.value[index] = el
}

const move = (event: KeyboardEvent, index: number) => {
  const total = props.car.photos.length
  let next: number | null = null
  if (event.key === 'ArrowRight') next = (index + 1) % total
  else if (event.key === 'ArrowLeft') next = (index - 1 + total) % total
  else if (event.key === 'Home') next = 0
  else if (event.key === 'End') next = total - 1
  if (next === null) return
  event.preventDefault()
  current.value = next
  thumbRefs.value[next]?.focus()
}

const { confirm } = useConfirm()

const remove = async () => {
  if (!props.car.vehicle_id) return
  const confirmed = await confirm({
    title: 'Quitar del club',
    message: 'Dejará de verse en el club y se pierden sus «me gusta». El coche y su historial siguen igual.',
    confirmLabel: 'Quitar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('club.destroy', props.car.vehicle_id))
}
</script>

<template>
  <Head :title="`${car.name} de ${car.author}`" />

  <WebLayout>
    <template #header>Club</template>

    <article class="mx-auto max-w-4xl space-y-6">
      <Link :href="route('club.index')" class="inline-flex min-h-11 w-fit items-center text-sm text-link underline underline-offset-2">Todos los coches</Link>
      <p v-if="car.hidden" class="rounded-lg border border-destructive bg-destructive/10 p-3 text-sm text-destructive">Oculto por moderación.</p>

      <section v-if="car.photos.length" class="space-y-3" :aria-label="`Fotos de ${car.name}`">
        <button
          type="button"
          aria-haspopup="dialog"
          class="block aspect-[3/2] max-h-[65dvh] w-full overflow-hidden rounded-xl border border-border bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
          @click="openPhoto"
          @keydown="move($event, current)"
        >
          <img :src="car.photos[current]" :alt="`${car.name}, foto ${current + 1} de ${car.photos.length}`" class="h-full w-full object-cover" />
        </button>
        <div
          v-if="car.photos.length > 1"
          class="flex gap-2 overflow-x-auto pb-1"
          role="group"
          aria-label="Miniaturas de las fotos"
        >
          <button
            v-for="(photo, index) in car.photos"
            :key="photo"
            :ref="(el) => setThumbRef(el, index)"
            type="button"
            class="relative h-16 w-24 shrink-0 overflow-hidden rounded-lg border-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            :class="index === current ? 'border-primary' : 'border-transparent hover:border-border'"
            :aria-label="`Ver foto ${index + 1} de ${car.photos.length}`"
            :aria-pressed="index === current"
            @click="current = index"
            @keydown="move($event, index)"
          >
            <img :src="photo" alt="" loading="lazy" class="h-full w-full object-cover" :class="index === current ? '' : 'opacity-80'" />
          </button>
        </div>
      </section>

      <PhotoViewer ref="viewer" :photos="viewerPhotos" :label="`Fotos de ${car.name}`" @change="current = $event" />

      <PageCard>
        <div class="space-y-5 pt-5">
          <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
              <h2 class="break-words text-[26px] font-bold leading-tight text-foreground">{{ car.name }}</h2>
              <p class="mt-1 text-sm text-muted-foreground">
                De
                <Link :href="route('profile.show', car.author_id)" class="font-medium text-primary underline underline-offset-2">{{ car.author }}</Link>
              </p>
            </div>

            <div v-if="car.mine" class="flex flex-wrap items-center gap-2">
              <span class="flex h-11 shrink-0 items-center gap-1 text-sm tabular-nums text-muted-foreground">
                <Heart class="h-4 w-4" aria-hidden="true" /> {{ car.likes }}<span class="sr-only"> me gusta</span>
              </span>
              <Button v-if="car.vehicle_id" as-child variant="outline" class="h-11">
                <Link :href="route('club.edit', car.vehicle_id)">Editar</Link>
              </Button>
              <Button v-if="car.vehicle_id && !car.hidden" type="button" variant="ghost" class="h-11" @click="remove">Quitar</Button>
            </div>
            <Button v-else :variant="car.liked ? 'default' : 'outline'" :aria-pressed="car.liked" class="h-11 w-full sm:w-auto" @click="like">
              <Heart class="h-4 w-4" :fill="car.liked ? 'currentColor' : 'none'" aria-hidden="true" />
              Me gusta<template v-if="car.likes"> · {{ car.likes }}</template>
            </Button>
          </header>

          <dl class="grid grid-cols-2 gap-x-4 gap-y-3 border-t border-border pt-4 sm:grid-cols-4">
            <div v-if="car.version" class="min-w-0">
              <dt class="text-sm text-muted-foreground">Versión</dt>
              <dd class="break-words font-medium text-foreground">{{ car.version }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-sm text-muted-foreground">Año</dt>
              <dd class="font-medium tabular-nums text-foreground">{{ car.year }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-sm text-muted-foreground">Combustible</dt>
              <dd class="font-medium text-foreground">{{ fuelTypes[car.fuel_type] ?? car.fuel_type }}</dd>
            </div>
            <div v-if="car.power_hp" class="min-w-0">
              <dt class="text-sm text-muted-foreground">Potencia</dt>
              <dd class="font-medium tabular-nums text-foreground">{{ car.power_hp }} CV</dd>
            </div>
          </dl>
        </div>
      </PageCard>

      <PageCard v-if="car.body" title="Su historia">
        <p class="max-w-[70ch] whitespace-pre-line break-words leading-relaxed text-foreground">{{ car.body }}</p>
      </PageCard>

      <PageCard v-if="car.mods.length" title="Qué lleva hecho">
        <ul>
          <li v-for="mod in car.mods" :key="mod.id" class="flex justify-between gap-4 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0">
            <div class="min-w-0">
              <h3 class="text-[17px] font-bold text-foreground">{{ mod.title }}</h3>
              <p v-if="mod.description" class="whitespace-pre-line break-words text-[15px] text-muted-foreground">{{ mod.description }}</p>
            </div>
            <span class="shrink-0 text-[15px] tabular-nums text-muted-foreground">{{ mod.year }}</span>
          </li>
        </ul>
      </PageCard>

      <footer class="flex flex-wrap items-center gap-x-4 text-sm text-muted-foreground [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-11 [&_button]:items-center">
        <Link :href="route('community.index', { brand: car.brand })" class="underline underline-offset-2">Foro de {{ car.brand }}</Link>
        <ReportButton v-if="!car.mine" type="car" :id="car.id" />
        <button v-if="canModerate" type="button" class="underline underline-offset-2" @click="setHidden(!car.hidden)">{{ car.hidden ? 'Volver a mostrar' : 'Ocultar' }}</button>
      </footer>

      <CommentSection :commentable="{ type: 'car', id: car.id }" :comments="comments" :can-moderate="canModerate" />
    </article>
  </WebLayout>
</template>
