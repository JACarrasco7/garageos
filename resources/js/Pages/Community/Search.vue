<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Search, SearchX } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import EmptyState from '@/Components/EmptyState.vue'
import PageCard from '@/Components/PageCard.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatDate } from '@/lib/format'

interface SearchItem {
  type: string
  type_label: string
  title: string
  author: string
  url: string
  when: string
  excerpt?: string
  past?: boolean
  cancelled?: boolean
}

interface SearchGroup {
  type: string
  label: string
  items: SearchItem[]
}

const props = defineProps<{
  meta: { title: string; description: string }
  query: string
  message: string | null
  groups: SearchGroup[]
}>()

const term = ref(props.query)

const submit = () => {
  const value = term.value.trim()
  router.get(route('community.search'), value ? { q: value } : {})
}
</script>

<template>
  <Head :title="meta.title">
    <meta name="description" :content="meta.description" />
  </Head>

  <WebLayout>
    <template #header>Buscar</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <form class="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-end" role="search" @submit.prevent="submit">
        <div class="min-w-0 flex-1 space-y-1">
          <Label for="community-search">Buscar en el foro, rutas, quedadas y club</Label>
          <Input id="community-search" v-model="term" type="search" maxlength="100" placeholder="Temas, rutas, quedadas, coches…" class="h-11" />
        </div>
        <Button type="submit" variant="outline" class="min-h-11 w-full shrink-0 sm:w-auto">
          <Search class="h-4 w-4" aria-hidden="true" />Buscar
        </Button>
      </form>

      <PageCard v-if="message">
        <p class="py-6 text-center text-muted-foreground" role="status">{{ message }}</p>
      </PageCard>

      <PageCard v-else-if="!groups.length">
        <EmptyState
          compact
          :icon="SearchX"
          title="Sin resultados"
          :description="`No hemos encontrado nada para «${query}». Prueba con otras palabras o abre un tema en el foro para preguntarlo.`"
        >
          <template #action>
            <Button as-child variant="outline" class="min-h-11"><Link :href="route('community.create')">Abrir un tema</Link></Button>
          </template>
        </EmptyState>
      </PageCard>

      <section v-for="group in groups" :key="group.type" class="space-y-3">
        <h2 class="text-xl font-bold text-foreground">{{ group.label }}</h2>
        <div class="rounded-[10px] border border-border bg-card px-4">
          <ul>
            <li v-for="(item, index) in group.items" :key="`${group.type}-${index}`">
              <Link :href="item.url" class="flex min-h-11 flex-col gap-2 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-3 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                <span class="min-w-0 space-y-1">
                  <span class="flex flex-wrap items-center gap-2">
                    <span class="break-words text-[17px] font-bold leading-snug text-foreground">{{ item.title }}</span>
                    <Badge v-if="item.cancelled" variant="destructive">Cancelada</Badge>
                    <Badge v-if="item.past" variant="secondary">Pasada</Badge>
                  </span>
                  <span v-if="item.excerpt" class="block break-words text-[15px] text-muted-foreground">{{ item.excerpt }}</span>
                  <span class="block break-words text-[15px] text-muted-foreground">{{ item.author }}</span>
                </span>
                <span class="shrink-0 text-[15px] text-muted-foreground sm:text-right">{{ formatDate(item.when) }}</span>
              </Link>
            </li>
          </ul>
        </div>
      </section>
    </div>
  </WebLayout>
</template>
