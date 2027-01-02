<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import PageCard from '@/Components/PageCard.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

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
  profile: {
    id: number
    name: string
    hidden: boolean
    mine: boolean
    following: boolean
    followers_count: number
    blocked_by_me: boolean
    accepts_messages: boolean
    can_message: boolean
  }
  cars: Paginated<Car>
  routes: Paginated<TripRouteItem>
  topics: Paginated<Topic>
  solutions: Paginated<Solution>
  categories: Record<string, string>
}>()

const followProcessing = ref(false)
const actionProcessing = ref(false)
const { confirm } = useConfirm()

const toggleFollow = () => {
  followProcessing.value = true
  const options = { preserveScroll: true, onFinish: () => (followProcessing.value = false) }
  if (props.profile.following) {
    router.delete(route('profile.unfollow', props.profile.id), options)
  } else {
    router.post(route('profile.follow', props.profile.id), {}, options)
  }
}

const startConversation = () => {
  actionProcessing.value = true
  router.post(route('messaging.start', props.profile.id), {}, {
    preserveScroll: true,
    onFinish: () => (actionProcessing.value = false),
  })
}

const toggleBlock = async () => {
  if (!props.profile.blocked_by_me) {
    const confirmed = await confirm({
      title: `Bloquear a ${props.profile.name}`,
      message: 'Ninguno de los dos podréis escribiros, comentar en lo del otro, seguir ni apuntaros a sus quedadas. La otra persona no recibe aviso.',
      confirmLabel: 'Bloquear',
      destructive: true,
    })
    if (!confirmed) return
  }

  actionProcessing.value = true
  const options = { preserveScroll: true, onFinish: () => (actionProcessing.value = false) }
  if (props.profile.blocked_by_me) {
    router.delete(route('profile.unblock', props.profile.id), options)
  } else {
    router.post(route('profile.block', props.profile.id), {}, options)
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
          <p class="text-[15px] text-muted-foreground">Aficionado</p>
          <h2 class="break-words text-[26px] font-bold leading-tight text-foreground">{{ profile.name }}</h2>
          <p class="text-[15px] text-muted-foreground">
            {{ profile.followers_count }} {{ profile.followers_count === 1 ? 'seguidor' : 'seguidores' }}
          </p>
        </div>
        <div v-if="!profile.mine" class="flex w-full flex-col gap-2 sm:w-auto sm:min-w-48">
          <BigButton
            :variant="profile.following ? 'secondary' : 'primary'"
            :disabled="followProcessing"
            @click="toggleFollow"
          >
            {{ followProcessing ? 'Guardando…' : profile.following ? 'Siguiendo' : 'Seguir' }}
          </BigButton>
          <BigButton
            v-if="profile.can_message"
            variant="secondary"
            :disabled="actionProcessing"
            @click="startConversation"
          >
            Escribir
          </BigButton>
          <p v-else-if="!profile.accepts_messages" class="text-center text-[15px] text-muted-foreground">
            No recibe mensajes.
          </p>
          <Button
            variant="ghost"
            class="min-h-11"
            :disabled="actionProcessing"
            @click="toggleBlock"
          >
            {{ profile.blocked_by_me ? 'Desbloquear' : 'Bloquear' }}
          </Button>
        </div>
      </header>

      <BigButton v-if="profile.mine" variant="secondary" :href="route('profile.edit')">Configurar mi perfil</BigButton>

      <p v-if="profile.hidden" class="rounded-[10px] border border-border bg-card p-3 text-[15px] text-muted-foreground">
        Tu perfil está oculto: solo tú puedes verlo.
        <Link :href="route('profile.edit')" class="inline-flex min-h-11 items-center text-link underline">Volver a mostrarlo</Link>
      </p>

      <PageCard title="Coches del club">
        <p v-if="!cars.data.length" class="py-1 text-[15px] text-muted-foreground">
          Todavía no ha enseñado ningún coche en el club.
        </p>
        <template v-else>
          <ul class="pt-1">
            <li v-for="car in cars.data" :key="car.id">
              <Link
                :href="route('club.show', car.id)"
                class="flex min-h-11 items-center gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
              >
                <span class="h-11 w-14 shrink-0 overflow-hidden rounded-[10px] bg-muted">
                  <img
                    v-if="car.photo"
                    :src="car.photo"
                    :alt="car.name"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover"
                  />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate text-[17px] font-bold leading-snug text-foreground">{{ car.name }}</span>
                  <span class="block truncate text-[15px] text-muted-foreground">{{ car.year }} · {{ car.likes }} me gusta</span>
                </span>
              </Link>
            </li>
          </ul>
          <div v-if="cars.prev_page_url || cars.next_page_url" class="flex justify-between gap-2 pt-3">
            <Button v-if="cars.prev_page_url" as-child variant="outline" class="min-h-11"><Link :href="cars.prev_page_url">Anteriores</Link></Button>
            <Button v-if="cars.next_page_url" as-child variant="outline" class="ml-auto min-h-11"><Link :href="cars.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Rutas públicas">
        <p v-if="!routes.data.length" class="py-1 text-[15px] text-muted-foreground">
          Todavía no ha compartido ninguna ruta.
        </p>
        <template v-else>
          <ul class="pt-1">
            <li v-for="item in routes.data" :key="item.id">
              <Link
                :href="route('trips.routes.show', item.id)"
                class="flex min-h-11 items-start justify-between gap-4 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
              >
                <span class="min-w-0">
                  <span class="block text-[17px] font-bold leading-snug text-foreground">{{ item.title }}</span>
                  <span class="block text-[15px] text-muted-foreground">
                    {{ item.region }}<template v-if="item.recommendations"> · {{ item.recommendations }} {{ item.recommendations === 1 ? 'recomendación' : 'recomendaciones' }}</template>
                  </span>
                </span>
                <span class="shrink-0 text-[15px] text-muted-foreground">unos {{ Math.round(item.distance_km) }} km</span>
              </Link>
            </li>
          </ul>
          <div v-if="routes.prev_page_url || routes.next_page_url" class="flex justify-between gap-2 pt-3">
            <Button v-if="routes.prev_page_url" as-child variant="outline" class="min-h-11"><Link :href="routes.prev_page_url">Anteriores</Link></Button>
            <Button v-if="routes.next_page_url" as-child variant="outline" class="ml-auto min-h-11"><Link :href="routes.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Temas en el foro">
        <p v-if="!topics.data.length" class="py-1 text-[15px] text-muted-foreground">
          Todavía no ha abierto ningún tema.
        </p>
        <template v-else>
          <ul class="pt-1">
            <li v-for="topic in topics.data" :key="topic.id">
              <Link
                :href="route('community.show', topic.slug)"
                class="flex min-h-11 items-start justify-between gap-4 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
              >
                <span class="min-w-0">
                  <span class="flex flex-wrap items-center gap-2">
                    <span class="text-[17px] font-bold leading-snug text-foreground">{{ topic.title }}</span>
                    <Badge v-if="topic.solved" variant="secondary">Resuelto</Badge>
                  </span>
                  <span class="block text-[15px] text-muted-foreground">{{ categories[topic.category] ?? topic.category }}</span>
                </span>
                <span class="shrink-0 text-right text-[15px] text-muted-foreground">
                  <span class="block">{{ topic.replies_count }} {{ topic.replies_count === 1 ? 'respuesta' : 'respuestas' }}</span>
                  <span class="block">{{ formatDate(topic.last_activity_at) }}</span>
                </span>
              </Link>
            </li>
          </ul>
          <div v-if="topics.prev_page_url || topics.next_page_url" class="flex justify-between gap-2 pt-3">
            <Button v-if="topics.prev_page_url" as-child variant="outline" class="min-h-11"><Link :href="topics.prev_page_url">Anteriores</Link></Button>
            <Button v-if="topics.next_page_url" as-child variant="outline" class="ml-auto min-h-11"><Link :href="topics.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>

      <PageCard title="Respuestas que solucionaron algo">
        <p v-if="!solutions.data.length" class="py-1 text-[15px] text-muted-foreground">
          Todavía no tiene ninguna respuesta marcada como solución.
        </p>
        <template v-else>
          <ul class="pt-1">
            <li
              v-for="solution in solutions.data"
              :key="solution.id"
              class="space-y-2 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
            >
              <Link :href="route('community.show', solution.topic.slug)" class="inline-flex min-h-11 items-center text-[15px] font-bold text-link underline">
                {{ solution.topic.title }}
              </Link>
              <p class="whitespace-pre-line break-words text-[15px] leading-relaxed text-foreground">{{ solution.body }}</p>
              <p class="text-sm text-muted-foreground">{{ formatDate(solution.created_at) }}</p>
            </li>
          </ul>
          <div v-if="solutions.prev_page_url || solutions.next_page_url" class="flex justify-between gap-2 pt-3">
            <Button v-if="solutions.prev_page_url" as-child variant="outline" class="min-h-11"><Link :href="solutions.prev_page_url">Anteriores</Link></Button>
            <Button v-if="solutions.next_page_url" as-child variant="outline" class="ml-auto min-h-11"><Link :href="solutions.next_page_url">Siguientes</Link></Button>
          </div>
        </template>
      </PageCard>
    </div>
  </WebLayout>
</template>