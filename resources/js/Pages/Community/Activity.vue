<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Activity, CalendarPlus, CarFront, MessageSquarePlus, Route as RouteIcon, Search } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import EmptyState from '@/Components/EmptyState.vue'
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
          <Input id="community-search" v-model="search" type="search" maxlength="100" placeholder="Temas, rutas, quedadas, coches…" class="h-11" />
        </div>
        <Button type="submit" variant="outline" class="min-h-11 w-full sm:w-auto">
          <Search class="h-4 w-4" aria-hidden="true" />Buscar
        </Button>
      </form>

      <SegmentedTabs label="Ver actividad" :items="tabs" />

      <BigButton :href="route('community.create')">
        <MessageSquarePlus class="h-5 w-5" aria-hidden="true" />Abrir un tema
      </BigButton>

      <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap">
        <Button as-child variant="outline" class="min-h-11 w-full sm:w-auto">
          <Link :href="route('trips.routes.create')"><RouteIcon class="h-4 w-4" aria-hidden="true" />Dibujar una ruta</Link>
        </Button>
        <Button as-child variant="outline" class="min-h-11 w-full sm:w-auto">
          <Link :href="route('trips.meetups.create')"><CalendarPlus class="h-4 w-4" aria-hidden="true" />Organizar quedada</Link>
        </Button>
        <Button as-child variant="outline" class="min-h-11 w-full sm:w-auto">
          <Link :href="route('club.index')"><CarFront class="h-4 w-4" aria-hidden="true" />Enseñar mi coche</Link>
        </Button>
      </div>

      <PageCard v-if="!hasActivity">
        <EmptyState
          compact
          :icon="Activity"
          :title="tab === 'following' ? 'Nada de la gente que sigues' : 'Aún no hay actividad'"
          :description="tab === 'following'
            ? 'Aquí verás lo que publiquen las personas que sigues. Entra en el perfil de alguien y pulsa «Seguir» para seguirlo.'
            : 'Abre un tema en el foro, dibuja una ruta, organiza una quedada o enseña tu coche en el club. Lo que pase después saldrá aquí.'"
        >
          <template #action>
            <Button as-child variant="outline" class="min-h-11"><Link :href="route('community.index')">Ir al foro</Link></Button>
          </template>
        </EmptyState>
      </PageCard>

      <section v-for="section in sections" :key="section.title" class="space-y-3">
        <h2 class="text-xl font-bold text-foreground">{{ section.title }}</h2>
        <div class="rounded-[10px] border border-border bg-card px-4">
          <ul>
            <li v-for="(item, index) in section.items" :key="`${section.title}-${item.type}-${index}`">
              <Link :href="item.url" class="flex min-h-11 items-start justify-between gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-3">
                <span class="min-w-0 space-y-1">
                  <span class="flex flex-wrap items-center gap-2">
                    <Badge variant="secondary">{{ item.type_label }}</Badge>
                    <span class="break-words text-[17px] font-bold leading-snug text-foreground">{{ item.title }}</span>
                  </span>
                  <span class="block text-[15px] text-muted-foreground">
                    {{ item.author }}
                    <template v-if="item.replies_count"> · {{ item.replies_count }} {{ item.replies_count === 1 ? 'respuesta' : 'respuestas' }}</template>
                  </span>
                </span>
                <span class="shrink-0 text-right text-[15px] text-muted-foreground">{{ formatDate(item.when) }}</span>
              </Link>
            </li>
          </ul>
        </div>
      </section>
    </div>
  </WebLayout>
</template>
