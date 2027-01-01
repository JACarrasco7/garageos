<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import ShareButtons from '@/Components/ShareButtons.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'
import { copyText } from '@/lib/share'

interface Action {
  label: string
  href: string
}

interface Paginated<T> {
  data: T[]
  prev_page_url: string | null
  next_page_url: string | null
}

interface Topic {
  id: number
  slug: string
  title: string
  category: string
  replies_count: number
  solved: boolean
  author: string
  last_activity_at: string
}

interface Car {
  id: number
  name: string
  year: number
  author: string
  photo: string | null
  likes: number
}

interface Guide {
  id: number
  title: string
  slug: string
  summary: string
  updated_at: string
}

interface Workshop {
  id: number
  name: string
  city: string | null
  province: string | null
  rating: number | null
  reviews_count: number
  jobs: number
}

const props = defineProps<{
  meta: { title: string; description: string }
  brand: string
  model: string
  url: string
  forum_url: string
  categories: Record<string, string>
  topics: Paginated<Topic>
  cars: Paginated<Car>
  guides: Paginated<Guide>
  workshops: Paginated<Workshop>
  start: { topics: Action; cars: Action; guides: Action; workshops: Action }
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))

const welcomeCopied = ref(false)
let welcomeTimer: ReturnType<typeof setTimeout> | undefined

onBeforeUnmount(() => clearTimeout(welcomeTimer))

const welcomeText = computed(
  () =>
    `¡Hola! Te comparto el rincón del ${props.brand} ${props.model} en GarageOS: temas del foro, coches del club, guías y talleres. Entra aquí: ${props.forum_url}`,
)

const copyWelcome = async () => {
  if (!(await copyText(welcomeText.value, 'Copia la bienvenida:'))) return
  welcomeCopied.value = true
  clearTimeout(welcomeTimer)
  welcomeTimer = setTimeout(() => (welcomeCopied.value = false), 2000)
}
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <component :is="layout">
    <template v-if="loggedIn" #header>Tu modelo</template>
    <template v-else #title>Tu modelo</template>

    <div class="mx-auto max-w-4xl space-y-6" :class="loggedIn ? '' : 'px-4 py-8'">
      <header class="space-y-2">
        <h2 class="text-3xl font-bold">{{ brand }} {{ model }}</h2>
        <p class="text-muted-foreground">Temas del foro, coches del club, guías y talleres de {{ brand }} {{ model }}.</p>
        <div class="flex flex-wrap items-center gap-2">
          <ShareButtons :url="url" :title="`${brand} ${model}`" />
          <Button class="min-h-11" size="sm" variant="outline" @click="copyWelcome">
            {{ welcomeCopied ? 'Bienvenida copiada' : 'Copiar bienvenida para tu grupo' }}
          </Button>
        </div>
      </header>

      <PageCard title="Temas del foro">
        <div v-if="!topics.data.length" class="space-y-3 py-2 text-sm text-muted-foreground">
          <p>Todavía no hay temas de este modelo.</p>
          <Button class="min-h-11" as-child size="sm"><Link :href="start.topics.href">{{ start.topics.label }}</Link></Button>
        </div>
        <template v-else>
          <ul class="divide-y divide-border">
            <li v-for="topic in topics.data" :key="topic.id">
              <Link :href="route('community.show', topic.slug)" class="flex items-start justify-between gap-4 py-3">
                <span class="min-w-0">
                  <span class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-foreground">{{ topic.title }}</span>
                    <Badge v-if="topic.solved" variant="secondary">Resuelto</Badge>
                  </span>
                  <span class="block text-sm text-muted-foreground">{{ categories[topic.category] }} · {{ topic.author }}</span>
                </span>
                <span class="shrink-0 text-right text-sm text-muted-foreground">
                  <span class="block">{{ topic.replies_count }} {{ topic.replies_count === 1 ? 'respuesta' : 'respuestas' }}</span>
                  <span class="block">{{ formatDate(topic.last_activity_at) }}</span>
                </span>
              </Link>
            </li>
          </ul>
          <div v-if="topics.prev_page_url || topics.next_page_url" class="flex justify-between pt-3">
            <Button class="min-h-11" v-if="topics.prev_page_url" as-child size="sm" variant="outline"><Link :href="topics.prev_page_url">Anteriores</Link></Button>
            <Button v-if="topics.next_page_url" as-child size="sm" variant="outline" class="ml-auto min-h-11"><Link :href="topics.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Coches del club">
        <div v-if="!cars.data.length" class="space-y-3 py-2 text-sm text-muted-foreground">
          <p>Todavía no hay coches de este modelo en el club.</p>
          <Button class="min-h-11" as-child size="sm"><Link :href="start.cars.href">{{ start.cars.label }}</Link></Button>
        </div>
        <template v-else>
          <ul class="grid gap-4 sm:grid-cols-2">
            <li v-for="car in cars.data" :key="car.id">
              <Link :href="route('club.show', car.id)" class="block overflow-hidden rounded-xl border border-border">
                <img v-if="car.photo" :src="car.photo" :alt="car.name" loading="lazy" width="600" height="400" class="aspect-[3/2] w-full object-cover" />
                <div class="space-y-1 p-3">
                  <p class="font-medium text-foreground">{{ car.name }}</p>
                  <p class="text-sm text-muted-foreground">{{ car.year }} · {{ car.author }}</p>
                  <p class="text-sm text-muted-foreground">{{ car.likes }} me gusta</p>
                </div>
              </Link>
            </li>
          </ul>
          <div v-if="cars.prev_page_url || cars.next_page_url" class="flex justify-between pt-3">
            <Button class="min-h-11" v-if="cars.prev_page_url" as-child size="sm" variant="outline"><Link :href="cars.prev_page_url">Anteriores</Link></Button>
            <Button v-if="cars.next_page_url" as-child size="sm" variant="outline" class="ml-auto min-h-11"><Link :href="cars.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Guías">
        <div v-if="!guides.data.length" class="space-y-3 py-2 text-sm text-muted-foreground">
          <p>Todavía no hay guías que hablen de este modelo.</p>
          <Button class="min-h-11" as-child size="sm"><Link :href="start.guides.href">{{ start.guides.label }}</Link></Button>
        </div>
        <template v-else>
          <ul class="divide-y divide-border">
            <li v-for="guide in guides.data" :key="guide.id" class="py-3">
              <Link :href="route('guides.show', guide.slug)" class="block space-y-1">
                <span class="block font-medium text-foreground">{{ guide.title }}</span>
                <span class="block text-sm text-muted-foreground">{{ guide.summary }}</span>
              </Link>
            </li>
          </ul>
          <div v-if="guides.prev_page_url || guides.next_page_url" class="flex justify-between pt-3">
            <Button class="min-h-11" v-if="guides.prev_page_url" as-child size="sm" variant="outline"><Link :href="guides.prev_page_url">Anteriores</Link></Button>
            <Button v-if="guides.next_page_url" as-child size="sm" variant="outline" class="ml-auto min-h-11"><Link :href="guides.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Talleres">
        <div v-if="!workshops.data.length" class="space-y-3 py-2 text-sm text-muted-foreground">
          <p>Todavía no hay talleres con trabajos confirmados de este modelo.</p>
          <Button class="min-h-11" as-child size="sm"><Link :href="start.workshops.href">{{ start.workshops.label }}</Link></Button>
        </div>
        <template v-else>
          <ul class="divide-y divide-border">
            <li v-for="workshop in workshops.data" :key="workshop.id">
              <Link :href="route('workshops.public.show', workshop.id)" class="flex items-start justify-between gap-4 py-3">
                <span class="min-w-0">
                  <span class="block font-medium text-foreground">{{ workshop.name }}</span>
                  <span class="block text-sm text-muted-foreground">{{ [workshop.city, workshop.province].filter(Boolean).join(' · ') }}</span>
                </span>
                <span class="shrink-0 text-right text-sm text-muted-foreground">
                  <span class="block">{{ workshop.rating === null ? 'Sin valorar' : `${workshop.rating} / 5 (${workshop.reviews_count})` }}</span>
                  <span class="block">{{ workshop.jobs }} {{ workshop.jobs === 1 ? 'trabajo' : 'trabajos' }} de este modelo</span>
                </span>
              </Link>
            </li>
          </ul>
          <div v-if="workshops.prev_page_url || workshops.next_page_url" class="flex justify-between pt-3">
            <Button class="min-h-11" v-if="workshops.prev_page_url" as-child size="sm" variant="outline"><Link :href="workshops.prev_page_url">Anteriores</Link></Button>
            <Button v-if="workshops.next_page_url" as-child size="sm" variant="outline" class="ml-auto min-h-11"><Link :href="workshops.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>
    </div>
  </component>
</template>
