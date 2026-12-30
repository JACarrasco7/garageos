<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import SegmentedTabs from '@/Components/SegmentedTabs.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatDate } from '@/lib/format'

interface Topic {
  id: number
  slug: string
  title: string
  category: string
  brand: string | null
  model: string | null
  replies_count: number
  solved: boolean
  author: string
  last_activity_at: string
}

type ForumFilters = {
  search?: string
  category?: string
  brand?: string
  solved?: boolean
  unanswered?: boolean
  mine?: boolean
  following?: boolean
}

type ForumView = 'all' | 'unanswered' | 'solved' | 'mine' | 'following'

const props = defineProps<{
  meta: { title: string; description: string }
  topics: { data: Topic[]; prev_page_url: string | null; next_page_url: string | null }
  categories: Record<string, string>
  filters: ForumFilters
  myBrands: string[]
  myModels: { label: string; url: string }[]
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))

const search = ref(props.filters.search ?? '')

const filter = (changes: Partial<ForumFilters>) => {
  const filled = Object.entries({ ...props.filters, ...changes }).filter(([, value]) => value)
  router.get(route('community.index'), Object.fromEntries(filled), { preserveState: true, preserveScroll: true })
}

const viewFlags: Record<ForumView, Partial<ForumFilters>> = {
  all: { solved: undefined, unanswered: undefined, mine: undefined, following: undefined },
  unanswered: { solved: undefined, unanswered: true, mine: undefined, following: undefined },
  solved: { solved: true, unanswered: undefined, mine: undefined, following: undefined },
  mine: { solved: undefined, unanswered: undefined, mine: true, following: undefined },
  following: { solved: undefined, unanswered: undefined, mine: undefined, following: true },
}

const activeView = computed<ForumView>(() => {
  if (props.filters.unanswered) return 'unanswered'
  if (props.filters.solved) return 'solved'
  if (props.filters.mine) return 'mine'
  if (props.filters.following) return 'following'
  return 'all'
})

const viewTabs = computed(() => {
  const views: { value: ForumView; label: string }[] = [
    { value: 'all', label: 'Todos' },
    { value: 'unanswered', label: 'Sin respuesta' },
    { value: 'solved', label: 'Resueltos' },
  ]
  if (loggedIn.value) {
    views.push({ value: 'mine', label: 'Mis temas' }, { value: 'following', label: 'Que sigo' })
  }
  return views.map((view) => ({
    label: view.label,
    active: activeView.value === view.value,
    onClick: () => filter(viewFlags[view.value]),
  }))
})

const setCategory = (event: Event) => {
  const value = (event.target as HTMLSelectElement).value
  filter({ category: value || undefined })
}

const setBrand = (event: Event) => {
  const value = (event.target as HTMLSelectElement).value
  filter({ brand: value || undefined })
}
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <component :is="layout">
    <template v-if="loggedIn" #header>Foro</template>

    <div class="mx-auto max-w-4xl space-y-6" :class="loggedIn ? '' : 'px-4 py-8'">
      <h1 v-if="!loggedIn" class="text-2xl font-semibold text-foreground">Foro</h1>

      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <form class="flex min-w-0 flex-1 flex-wrap items-end gap-2" @submit.prevent="filter({ search })">
          <div class="w-full min-w-0 space-y-1 sm:w-auto sm:flex-1 sm:basis-56">
            <Label for="search">Buscar</Label>
            <Input id="search" v-model="search" type="search" maxlength="100" placeholder="testigo motor, correa, Golf…" />
          </div>
          <div class="grid min-w-0 flex-1 grid-cols-2 items-end gap-2 sm:flex sm:flex-none">
            <div class="min-w-0 sm:w-auto sm:flex-none">
              <Label for="category" class="sr-only">Categoría</Label>
              <select
                id="category"
                :value="filters.category ?? ''"
                class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                @change="setCategory"
              >
                <option value="">Todas las categorías</option>
                <option v-for="(label, value) in categories" :key="value" :value="value">{{ label }}</option>
              </select>
            </div>
            <div v-if="myBrands.length" class="min-w-0 sm:w-auto sm:flex-none">
              <Label for="brand" class="sr-only">Marca</Label>
              <select
                id="brand"
                :value="filters.brand ?? ''"
                class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                @change="setBrand"
              >
                <option value="">Todas las marcas</option>
                <option v-for="brand in myBrands" :key="brand" :value="brand">{{ brand }}</option>
              </select>
            </div>
            <Button type="submit" variant="outline" class="col-span-2 shrink-0 sm:col-span-1">Buscar</Button>
          </div>
        </form>
        <Button as-child class="w-full sm:w-auto"><Link :href="route('community.create')">Abrir un tema</Link></Button>
      </div>

      <SegmentedTabs label="Ver temas del foro" :items="viewTabs" />

      <div v-if="myModels.length" class="flex flex-wrap items-center gap-x-4 text-sm">
        <span class="text-muted-foreground">Tus modelos:</span>
        <Link
          v-for="item in myModels"
          :key="item.url"
          :href="item.url"
          class="inline-flex min-h-10 items-center text-primary underline underline-offset-2"
        >
          Mi {{ item.label }}
        </Link>
      </div>

      <PageCard>
        <div v-if="!topics.data.length" class="space-y-4 py-10 text-center">
          <p class="text-muted-foreground">No hay temas aquí todavía. Pregunta lo que necesites o cuenta algo de tu coche.</p>
          <Button as-child><Link :href="route('community.create')">Abrir un tema</Link></Button>
        </div>
        <ul v-else class="divide-y divide-border pt-2">
          <li v-for="topic in topics.data" :key="topic.id">
            <Link :href="route('community.show', topic.slug)" class="flex items-start justify-between gap-4 py-4">
              <span class="min-w-0">
                <span class="flex flex-wrap items-center gap-2">
                  <span class="font-medium break-words text-foreground">{{ topic.title }}</span>
                  <Badge v-if="topic.solved" variant="secondary">Resuelto</Badge>
                </span>
                <span class="block text-sm text-muted-foreground">
                  {{ categories[topic.category] }}
                  <template v-if="topic.brand"> · {{ topic.brand }} {{ topic.model }}</template>
                  · {{ topic.author }}
                </span>
              </span>
              <span class="shrink-0 text-right text-sm text-muted-foreground">
                <span class="block">{{ topic.replies_count }} {{ topic.replies_count === 1 ? 'respuesta' : 'respuestas' }}</span>
                <span class="block">{{ formatDate(topic.last_activity_at) }}</span>
              </span>
            </Link>
          </li>
        </ul>
      </PageCard>

      <div v-if="topics.prev_page_url || topics.next_page_url" class="flex justify-between">
        <Button v-if="topics.prev_page_url" as-child variant="outline"><Link :href="topics.prev_page_url">Más nuevos</Link></Button>
        <Button v-if="topics.next_page_url" as-child variant="outline" class="ml-auto"><Link :href="topics.next_page_url">Más antiguos</Link></Button>
      </div>
    </div>
  </component>
</template>
