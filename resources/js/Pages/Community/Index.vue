<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import PageCard from '@/Components/PageCard.vue'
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

const props = defineProps<{
  meta: { title: string; description: string }
  topics: { data: Topic[]; prev_page_url: string | null; next_page_url: string | null }
  categories: Record<string, string>
  filters: { search?: string; category?: string; brand?: string; solved?: boolean; unanswered?: boolean; mine?: boolean; following?: boolean }
  myBrands: string[]
  myModels: { label: string; url: string }[]
}>()

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))

const search = ref(props.filters.search ?? '')

const filter = (changes: Partial<typeof props.filters>) => {
  const filled = Object.entries({ ...props.filters, ...changes }).filter(([, value]) => value)
  router.get(route('community.index'), Object.fromEntries(filled), { preserveState: true, preserveScroll: true })
}
const toggle = (key: 'category' | 'brand', value: string) => filter({ [key]: props.filters[key] === value ? undefined : value })
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <component :is="layout">
    <template v-if="loggedIn" #header>Comunidad</template>

    <div class="mx-auto max-w-4xl space-y-6" :class="loggedIn ? '' : 'px-4 py-8'">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <form class="flex min-w-64 flex-1 items-end gap-2" @submit.prevent="filter({ search })">
          <div class="flex-1 space-y-1">
            <Label for="search">Buscar</Label>
            <Input id="search" v-model="search" type="search" maxlength="100" placeholder="testigo motor, correa, Golf…" />
          </div>
          <Button type="submit" variant="outline">Buscar</Button>
        </form>
        <Button as-child><Link :href="route('community.create')">Abrir un tema</Link></Button>
      </div>

      <div class="flex flex-wrap gap-2">
        <Button
          v-for="(label, value) in categories"
          :key="value"
          size="sm"
          :variant="filters.category === value ? 'default' : 'outline'"
          :aria-pressed="filters.category === value"
          @click="toggle('category', String(value))"
        >
          {{ label }}
        </Button>
        <Button
          v-for="brand in myBrands"
          :key="brand"
          size="sm"
          :variant="filters.brand === brand ? 'default' : 'outline'"
          :aria-pressed="filters.brand === brand"
          @click="toggle('brand', brand)"
        >
          Solo {{ brand }}
        </Button>
        <Button
          size="sm"
          :variant="filters.solved ? 'default' : 'outline'"
          :aria-pressed="!!filters.solved"
          @click="filter({ solved: filters.solved ? undefined : true })"
        >
          Resueltos
        </Button>
        <Button
          size="sm"
          :variant="filters.unanswered ? 'default' : 'outline'"
          :aria-pressed="!!filters.unanswered"
          @click="filter({ unanswered: filters.unanswered ? undefined : true })"
        >
          Sin respuesta
        </Button>
        <template v-if="loggedIn">
          <Button
            size="sm"
            :variant="filters.mine ? 'default' : 'outline'"
            :aria-pressed="!!filters.mine"
            @click="filter({ mine: filters.mine ? undefined : true })"
          >
            Mis temas
          </Button>
          <Button
            size="sm"
            :variant="filters.following ? 'default' : 'outline'"
            :aria-pressed="!!filters.following"
            @click="filter({ following: filters.following ? undefined : true })"
          >
            Que sigo
          </Button>
        </template>
        <Button v-for="item in myModels" :key="item.url" as-child size="sm" variant="outline">
          <Link :href="item.url">Mi {{ item.label }}</Link>
        </Button>
      </div>

      <PageCard>
        <p v-if="!topics.data.length" class="py-10 text-center text-muted-foreground">
          No hay temas aquí todavía. Pregunta lo que necesites o cuenta algo de tu coche.
        </p>
        <ul v-else class="divide-y divide-border pt-2">
          <li v-for="topic in topics.data" :key="topic.id">
            <Link :href="route('community.show', topic.slug)" class="flex items-start justify-between gap-4 py-4">
              <span class="min-w-0">
                <span class="flex flex-wrap items-center gap-2">
                  <span class="font-medium text-foreground">{{ topic.title }}</span>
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
