<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Heart } from 'lucide-vue-next'
import CommentSection from '@/Components/CommentSection.vue'
import ReportButton from '@/Components/ReportButton.vue'
import { Button } from '@/Components/ui/button'
import WebLayout from '@/layouts/WebLayout.vue'
import { fuelTypes } from '@/lib/vehicle'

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
const facts = computed(() =>
  [props.car.version, props.car.year, fuelTypes[props.car.fuel_type] ?? props.car.fuel_type, props.car.power_hp && `${props.car.power_hp} CV`]
    .filter(Boolean)
    .join(' · '),
)
const keep = { preserveScroll: true, preserveState: true }
const like = () => router.post(route('club.like', props.car.id), {}, keep)
const setHidden = (hidden: boolean) => router.put(route('community.visibility', { type: 'car', id: props.car.id }), { hidden }, keep)
</script>

<template>
  <Head :title="`${car.name} de ${car.author}`" />

  <WebLayout>
    <template #header>Club</template>

    <article class="mx-auto max-w-4xl space-y-6">
      <Link :href="route('club.index')" class="block w-fit text-sm text-primary underline">Todos los coches</Link>
      <p v-if="car.hidden" class="rounded-lg border border-destructive p-3 text-sm text-destructive">Oculto por moderación.</p>

      <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 class="text-3xl font-semibold">{{ car.name }}</h1>
          <p class="mt-1 text-muted-foreground">{{ facts }}</p>
          <p class="text-muted-foreground">De <Link :href="route('profile.show', car.author_id)" class="underline">{{ car.author }}</Link></p>
        </div>
        <Button v-if="car.mine" as-child variant="outline"><Link :href="route('club.edit', car.vehicle_id!)">Editar</Link></Button>
        <Button v-else :variant="car.liked ? 'default' : 'outline'" :aria-pressed="car.liked" @click="like">
          <Heart class="h-4 w-4" :fill="car.liked ? 'currentColor' : 'none'" /> Me gusta<template v-if="car.likes"> · {{ car.likes }}</template>
        </Button>
      </header>

      <div v-if="car.photos.length" class="space-y-3">
        <a :href="car.photos[current]" target="_blank" rel="noopener" class="block aspect-[3/2] max-h-[65dvh] w-full overflow-hidden rounded-xl bg-muted">
          <img :src="car.photos[current]" :alt="`${car.name}, foto ${current + 1}`" class="h-full w-full object-cover" />
        </a>
        <div v-if="car.photos.length > 1" class="flex gap-2 overflow-x-auto pb-1">
          <button
            v-for="(photo, index) in car.photos"
            :key="photo"
            type="button"
            class="h-16 w-24 shrink-0 overflow-hidden rounded-lg border-2"
            :class="index === current ? 'border-primary' : 'border-transparent'"
            :aria-label="`Ver foto ${index + 1}`"
            :aria-current="index === current"
            @click="current = index"
          >
            <img :src="photo" alt="" loading="lazy" class="h-full w-full object-cover" />
          </button>
        </div>
      </div>

      <p v-if="car.body" class="max-w-prose whitespace-pre-line break-words leading-relaxed">{{ car.body }}</p>

      <section v-if="car.mods.length" class="rounded-xl border border-border bg-card p-5">
        <h2 class="text-lg font-semibold">Qué lleva hecho</h2>
        <ul class="mt-2 divide-y divide-border">
          <li v-for="mod in car.mods" :key="mod.id" class="flex justify-between gap-6 py-3">
            <div class="min-w-0">
              <h3 class="font-medium">{{ mod.title }}</h3>
              <p v-if="mod.description" class="whitespace-pre-line break-words text-sm text-muted-foreground">{{ mod.description }}</p>
            </div>
            <span class="shrink-0 text-sm tabular-nums text-muted-foreground">{{ mod.year }}</span>
          </li>
        </ul>
      </section>

      <footer class="flex flex-wrap gap-4 text-sm text-muted-foreground">
        <Link :href="route('community.index', { brand: car.brand })" class="underline">Foro de {{ car.brand }}</Link>
        <ReportButton v-if="!car.mine" type="car" :id="car.id" />
        <button v-if="canModerate" type="button" class="underline" @click="setHidden(!car.hidden)">{{ car.hidden ? 'Volver a mostrar' : 'Ocultar' }}</button>
      </footer>

      <CommentSection :commentable="{ type: 'car', id: car.id }" :comments="comments" :can-moderate="canModerate" />
    </article>
  </WebLayout>
</template>
