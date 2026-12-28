<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Activity, CalendarPlus, CarFront, MessageSquarePlus, Route as RouteIcon, Search } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import SegmentedTabs from '@/Components/SegmentedTabs.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatDate } from '@/lib/format'

interface ActivityItem {
  type: string
  type_label: string
  title: string
  author: string
  url: string
  when: string
  replies_count?: number
}

const props = defineProps<{
  meta: { title: string; description: string }
  tab: 'all' | 'following'
  brandBlocks: { brand: string; items: ActivityItem[] }[]
  items: ActivityItem[]
}>()

const tabs = computed(() => [
  { label: 'Todo', href: route('community.activity'), active: props.tab === 'all' },
  { label: 'Gente que sigo', href: route('community.activity', { tab: 'following' }), active: props.tab === 'following' },
])

const sections = computed(() => [
  ...props.brandBlocks.map((block) => ({ title: `De tu ${block.brand}`, items: block.items })),
  ...(props.items.length ? [{ title: 'Actividad reciente', items: props.items }] : []),
])

const hasActivity = computed(() => sections.value.length > 0)

const search = ref('')

const openSearch = () => {
  const term = search.value.trim()
  router.get(route('community.search'), term ? { q: term } : {})
}
</script>

<template>
  <Head :title="props.meta.title">
    <meta name="description" :content="props.meta.description" />
  </Head>

  <WebLayout>
    <template #header>Actividad reciente</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <form class="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-end" role="search" @submit.prevent="openSearch">
        <div class="min-w-0 flex-1 space-y-1">
          <Label for="community-search">Buscar en la comunidad</Label>
          <Input id="community-search" v-model="search" type="search" maxlength="100" placeholder="Temas, rutas, quedadas, coches…" />
        </div>
        <Button type="submit" variant="outline" class="w-full sm:w-auto">
          <Search class="h-4 w-4" aria-hidden="true" />Buscar
        </Button>
      </form>

      <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap">
        <Button as-child variant="outline" class="w-full sm:w-auto">
          <Link :href="route('community.create')"><MessageSquarePlus class="h-4 w-4" aria-hidden="true" />Abrir un tema</Link>
        </Button>
        <Button as-child variant="outline" class="w-full sm:w-auto">
          <Link :href="route('trips.routes.create')"><RouteIcon class="h-4 w-4" aria-hidden="true" />Dibujar una ruta</Link>
        </Button>
        <Button as-child variant="outline" class="w-full sm:w-auto">
          <Link :href="route('trips.meetups.create')"><CalendarPlus class="h-4 w-4" aria-hidden="true" />Organizar quedada</Link>
        </Button>
        <Button as-child variant="outline" class="w-full sm:w-auto">
          <Link :href="route('club.index')"><CarFront class="h-4 w-4" aria-hidden="true" />Enseñar mi coche</Link>
        </Button>
      </div>

      <SegmentedTabs label="Ver actividad" :items="tabs" />

      <PageCard v-if="!hasActivity">
        <div class="flex flex-col items-center gap-3 py-10 text-center">
          <Activity class="h-10 w-10 text-muted-foreground" aria-hidden="true" />
          <template v-if="tab === 'following'">
            <h2 class="text-lg font-semibold text-foreground">Nada de la gente que sigues</h2>
            <p class="max-w-md text-sm text-muted-foreground">
              Aquí verás lo que publiquen las personas que sigues. Entra en el perfil de alguien y pulsa «Seguir» para seguirlo.
            </p>
            <Button as-child variant="outline"><Link :href="route('community.index')">Ir al foro</Link></Button>
          </template>
          <template v-else>
            <h2 class="text-lg font-semibold text-foreground">Aún no hay actividad</h2>
            <p class="max-w-md text-sm text-muted-foreground">
              Abre un tema en el foro, dibuja una ruta, organiza una quedada o enseña tu coche en el club. Lo que pase después saldrá aquí.
            </p>
            <Button as-child variant="outline"><Link :href="route('community.index')">Ir al foro</Link></Button>
          </template>
        </div>
      </PageCard>

      <section v-for="section in sections" :key="section.title" class="space-y-3">
        <h2 class="text-lg font-semibold text-foreground">{{ section.title }}</h2>
        <PageCard>
          <ul class="divide-y divide-border pt-2">
            <li v-for="(item, index) in section.items" :key="`${section.title}-${item.type}-${index}`">
              <Link :href="item.url" class="flex items-start justify-between gap-3 py-3">
                <span class="min-w-0 space-y-1">
                  <span class="flex flex-wrap items-center gap-2">
                    <Badge variant="secondary">{{ item.type_label }}</Badge>
                    <span class="break-words font-medium text-foreground">{{ item.title }}</span>
                  </span>
                  <span class="block text-sm text-muted-foreground">
                    {{ item.author }}
                    <template v-if="item.replies_count"> · {{ item.replies_count }} {{ item.replies_count === 1 ? 'respuesta' : 'respuestas' }}</template>
                  </span>
                </span>
                <span class="shrink-0 text-right text-sm text-muted-foreground">{{ formatDate(item.when) }}</span>
              </Link>
            </li>
          </ul>
        </PageCard>
      </section>
    </div>
  </WebLayout>
</template>
