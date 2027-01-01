<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Car, Heart } from 'lucide-vue-next'
import BigButton from '@/Components/BigButton.vue'
import PageCard from '@/Components/PageCard.vue'
import EmptyState from '@/Components/EmptyState.vue'
import WebLayout from '@/layouts/WebLayout.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

const props = defineProps<{
  cars: {
    data: { id: number; name: string; year: number; author: string; photo: string | null; likes: number }[]
    prev_page_url: string | null
    next_page_url: string | null
  }
  search: string | null
  mine: { id: number; brand: string; model: string }[]
}>()

const search = ref(props.search ?? '')
const find = () => router.get(route('club.index'), search.value ? { search: search.value } : {}, { preserveState: true })

const publishHref = computed(() =>
  props.mine.length ? route('club.edit', props.mine[0].id) : route('vehicles.create'),
)
const publishLabel = computed(() =>
  props.mine.length ? `Enseñar mi ${props.mine[0].brand} ${props.mine[0].model}` : 'Publicar mi coche',
)
</script>

<template>
  <Head title="Club" />

  <WebLayout>
    <template #header>Club</template>

    <div class="mx-auto max-w-5xl space-y-6">
      <form class="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-end" role="search" @submit.prevent="find">
        <div class="min-w-0 space-y-1 sm:flex-1 sm:basis-64">
          <Label for="search">Marca o modelo</Label>
          <Input id="search" v-model="search" type="search" maxlength="100" placeholder="Golf, Brera, 206…" class="h-11" />
        </div>
        <Button type="submit" variant="outline" class="min-h-11 w-full shrink-0 sm:w-auto">Buscar</Button>
      </form>

      <BigButton v-if="mine.length" :href="publishHref">{{ publishLabel }}</BigButton>
      <BigButton v-else :href="route('vehicles.create')">Publicar mi coche</BigButton>

      <div v-if="mine.length > 1" class="flex flex-wrap gap-2">
        <Button v-for="vehicle in mine.slice(1, 4)" :key="vehicle.id" as-child variant="outline" class="min-h-11 whitespace-normal py-2">
          <Link :href="route('club.edit', vehicle.id)">Enseñar mi {{ vehicle.brand }} {{ vehicle.model }}</Link>
        </Button>
      </div>

      <PageCard v-if="!cars.data.length">
        <EmptyState
          :icon="Car"
          :title="props.search ? 'Nadie ha enseñado uno así' : 'Estrena el club'"
          description="Aquí cada uno enseña su coche: fotos, qué le ha hecho y por qué."
        >
          <template #action>
            <Button v-if="props.search" as-child variant="outline" class="min-h-11">
              <Link :href="route('club.index')">Ver todos los coches</Link>
            </Button>
          </template>
        </EmptyState>
      </PageCard>

      <div v-else class="rounded-[10px] border border-border bg-card px-4">
        <ul>
          <li v-for="car in cars.data" :key="car.id">
            <Link
              :href="route('club.show', car.id)"
              class="flex min-h-11 items-center gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-3"
            >
              <span class="h-11 w-14 shrink-0 overflow-hidden rounded-[10px] bg-muted">
                <img
                  v-if="car.photo"
                  :src="car.photo"
                  :alt="`${car.name}, de ${car.author}`"
                  loading="lazy"
                  decoding="async"
                  class="h-full w-full object-cover"
                />
                <span v-else class="flex h-full w-full items-center justify-center">
                  <Car class="h-5 w-5 text-muted-foreground" aria-hidden="true" />
                </span>
              </span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-[17px] font-bold leading-snug text-foreground">{{ car.name }}</span>
                <span class="block truncate text-[15px] text-muted-foreground">{{ car.year }} · de {{ car.author }}</span>
              </span>
              <span class="flex shrink-0 items-center gap-1 text-[15px] tabular-nums text-muted-foreground">
                <Heart class="h-4 w-4" aria-hidden="true" /> {{ car.likes }}<span class="sr-only"> me gusta</span>
              </span>
            </Link>
          </li>
        </ul>
      </div>

      <div v-if="cars.prev_page_url || cars.next_page_url" class="flex justify-between gap-2">
        <Button v-if="cars.prev_page_url" as-child variant="outline" class="min-h-11"><Link :href="cars.prev_page_url">Anteriores</Link></Button>
        <Button v-if="cars.next_page_url" as-child variant="outline" class="ml-auto min-h-11"><Link :href="cars.next_page_url">Siguientes</Link></Button>
      </div>
    </div>
  </WebLayout>
</template>
