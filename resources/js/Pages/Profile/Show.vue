<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'

interface Paginated<T> {
  data: T[]
  prev_page_url: string | null
  next_page_url: string | null
}

interface Car {
  id: number
  name: string
  year: number
  photo: string | null
  likes: number
}

interface TripRouteItem {
  id: number
  title: string
  region: string
  distance_km: number
  recommendations: number
}

interface Topic {
  id: number
  slug: string
  title: string
  category: string
  replies_count: number
  solved: boolean
  last_activity_at: string
}

interface Solution {
  id: number
  body: string
  created_at: string
  topic: { id: number; slug: string; title: string }
}

const props = defineProps<{
  meta: { title: string; description: string }
  profile: { id: number; name: string; hidden: boolean; mine: boolean; following: boolean; followers_count: number }
  cars: Paginated<Car>
  routes: Paginated<TripRouteItem>
  topics: Paginated<Topic>
  solutions: Paginated<Solution>
  categories: Record<string, string>
}>()

const followProcessing = ref(false)

const toggleFollow = () => {
  followProcessing.value = true
  const options = { preserveScroll: true, onFinish: () => (followProcessing.value = false) }
  if (props.profile.following) {
    router.delete(route('profile.unfollow', props.profile.id), options)
  } else {
    router.post(route('profile.follow', props.profile.id), {}, options)
  }
}
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <WebLayout>
    <template #header>Perfil</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <header class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
          <p class="text-sm text-muted-foreground">Aficionado</p>
          <h1 class="break-words text-3xl font-bold text-foreground">{{ profile.name }}</h1>
          <p class="text-sm text-muted-foreground">
            {{ profile.followers_count }} {{ profile.followers_count === 1 ? 'seguidor' : 'seguidores' }}
          </p>
        </div>
        <Button v-if="profile.mine" as-child size="sm" variant="outline" class="w-full shrink-0 sm:w-auto">
          <Link :href="route('profile.edit')">Configurar mi perfil</Link>
        </Button>
        <Button
          v-else
          size="sm"
          :variant="profile.following ? 'outline' : 'default'"
          :disabled="followProcessing"
          class="w-full shrink-0 sm:w-auto"
          @click="toggleFollow"
        >
          {{ followProcessing ? 'Guardando…' : profile.following ? 'Siguiendo' : 'Seguir' }}
        </Button>
      </header>

      <p v-if="profile.hidden" class="rounded-lg border border-border bg-muted/50 p-3 text-sm text-muted-foreground">
        Tu perfil está oculto: solo tú puedes verlo.
        <Link :href="route('profile.edit')" class="underline">Volver a mostrarlo</Link>
      </p>

      <PageCard title="Coches del club">
        <p v-if="!cars.data.length" class="py-2 text-sm text-muted-foreground">
          Todavía no ha enseñado ningún coche en el club.
        </p>
        <template v-else>
          <ul class="grid gap-4 pt-2 sm:grid-cols-2">
            <li v-for="car in cars.data" :key="car.id">
              <Link :href="route('club.show', car.id)" class="block overflow-hidden rounded-xl border border-border">
                <img v-if="car.photo" :src="car.photo" :alt="car.name" loading="lazy" width="600" height="400" class="aspect-[3/2] w-full object-cover" />
                <div class="space-y-1 p-3">
                  <p class="font-medium text-foreground">{{ car.name }}</p>
                  <p class="text-sm text-muted-foreground">{{ car.year }} · {{ car.likes }} me gusta</p>
                </div>
              </Link>
            </li>
          </ul>
          <div v-if="cars.prev_page_url || cars.next_page_url" class="flex justify-between pt-3">
            <Button v-if="cars.prev_page_url" as-child size="sm" variant="outline"><Link :href="cars.prev_page_url">Anteriores</Link></Button>
            <Button v-if="cars.next_page_url" as-child size="sm" variant="outline" class="ml-auto"><Link :href="cars.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Rutas públicas">
        <p v-if="!routes.data.length" class="py-2 text-sm text-muted-foreground">
          Todavía no ha compartido ninguna ruta.
        </p>
        <template v-else>
          <ul class="divide-y divide-border">
            <li v-for="item in routes.data" :key="item.id">
              <Link :href="route('trips.routes.show', item.id)" class="flex justify-between gap-4 py-3">
                <span class="min-w-0">
                  <span class="block font-medium text-foreground">{{ item.title }}</span>
                  <span class="block text-sm text-muted-foreground">
                    {{ item.region }}<template v-if="item.recommendations"> · {{ item.recommendations }} {{ item.recommendations === 1 ? 'recomendación' : 'recomendaciones' }}</template>
                  </span>
                </span>
                <span class="shrink-0 text-sm text-muted-foreground">unos {{ Math.round(item.distance_km) }} km</span>
              </Link>
            </li>
          </ul>
          <div v-if="routes.prev_page_url || routes.next_page_url" class="flex justify-between pt-3">
            <Button v-if="routes.prev_page_url" as-child size="sm" variant="outline"><Link :href="routes.prev_page_url">Anteriores</Link></Button>
            <Button v-if="routes.next_page_url" as-child size="sm" variant="outline" class="ml-auto"><Link :href="routes.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Temas en el foro">
        <p v-if="!topics.data.length" class="py-2 text-sm text-muted-foreground">
          Todavía no ha abierto ningún tema.
        </p>
        <template v-else>
          <ul class="divide-y divide-border">
            <li v-for="topic in topics.data" :key="topic.id">
              <Link :href="route('community.show', topic.slug)" class="flex items-start justify-between gap-4 py-3">
                <span class="min-w-0">
                  <span class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-foreground">{{ topic.title }}</span>
                    <Badge v-if="topic.solved" variant="secondary">Resuelto</Badge>
                  </span>
                  <span class="block text-sm text-muted-foreground">{{ categories[topic.category] ?? topic.category }}</span>
                </span>
                <span class="shrink-0 text-right text-sm text-muted-foreground">
                  <span class="block">{{ topic.replies_count }} {{ topic.replies_count === 1 ? 'respuesta' : 'respuestas' }}</span>
                  <span class="block">{{ formatDate(topic.last_activity_at) }}</span>
                </span>
              </Link>
            </li>
          </ul>
          <div v-if="topics.prev_page_url || topics.next_page_url" class="flex justify-between pt-3">
            <Button v-if="topics.prev_page_url" as-child size="sm" variant="outline"><Link :href="topics.prev_page_url">Anteriores</Link></Button>
            <Button v-if="topics.next_page_url" as-child size="sm" variant="outline" class="ml-auto"><Link :href="topics.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Respuestas que solucionaron algo">
        <p v-if="!solutions.data.length" class="py-2 text-sm text-muted-foreground">
          Todavía no tiene ninguna respuesta marcada como solución.
        </p>
        <template v-else>
          <ul class="divide-y divide-border">
            <li v-for="solution in solutions.data" :key="solution.id" class="space-y-2 py-3">
              <Link :href="route('community.show', solution.topic.slug)" class="block font-medium text-primary underline">
                {{ solution.topic.title }}
              </Link>
              <p class="whitespace-pre-line break-words text-sm leading-relaxed text-foreground">{{ solution.body }}</p>
              <p class="text-xs text-muted-foreground">{{ formatDate(solution.created_at) }}</p>
            </li>
          </ul>
          <div v-if="solutions.prev_page_url || solutions.next_page_url" class="flex justify-between pt-3">
            <Button v-if="solutions.prev_page_url" as-child size="sm" variant="outline"><Link :href="solutions.prev_page_url">Anteriores</Link></Button>
            <Button v-if="solutions.next_page_url" as-child size="sm" variant="outline" class="ml-auto"><Link :href="solutions.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>
    </div>
  </WebLayout>
</template>
