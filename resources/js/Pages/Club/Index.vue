<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Car, Heart } from 'lucide-vue-next'
import PageCard from '@/Components/PageCard.vue'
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
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <form class="flex min-w-0 flex-1 flex-wrap items-end gap-2" role="search" @submit.prevent="find">
          <div class="w-full min-w-0 space-y-1 sm:w-auto sm:flex-1 sm:basis-64">
            <Label for="search">Marca o modelo</Label>
            <Input id="search" v-model="search" type="search" maxlength="100" placeholder="Golf, Brera, 206…" class="h-11" />
          </div>
          <Button type="submit" variant="outline" class="h-11 shrink-0">Buscar</Button>
        </form>
        <div v-if="mine.length" class="flex flex-wrap gap-2">
          <Button v-for="vehicle in mine.slice(0, 3)" :key="vehicle.id" as-child class="min-h-11 w-full whitespace-normal py-2 sm:w-auto">
            <Link :href="route('club.edit', vehicle.id)">Enseñar mi {{ vehicle.brand }} {{ vehicle.model }}</Link>
          </Button>
        </div>
      </div>

      <PageCard v-if="!cars.data.length">
        <div class="flex flex-col items-center gap-4 py-10 text-center">
          <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-accent text-primary">
            <Car class="h-8 w-8" aria-hidden="true" />
          </span>
          <div class="max-w-sm space-y-1">
            <h2 class="text-lg font-semibold text-foreground">{{ props.search ? 'Nadie ha enseñado uno así' : 'Estrena el club' }}</h2>
            <p class="text-sm text-muted-foreground">Aquí cada uno enseña su coche: fotos, qué le ha hecho y por qué.</p>
          </div>
          <div class="flex flex-wrap justify-center gap-2">
            <Button v-if="props.search" as-child variant="outline" class="h-11">
              <Link :href="route('club.index')">Ver todos los coches</Link>
            </Button>
            <Button as-child class="min-h-11 whitespace-normal py-2">
              <Link :href="publishHref">{{ publishLabel }}</Link>
            </Button>
          </div>
        </div>
      </PageCard>

      <ul v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="car in cars.data" :key="car.id">
          <Link
            :href="route('club.show', car.id)"
            class="panel group block h-full overflow-hidden transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
          >
            <div class="aspect-[4/3] w-full overflow-hidden bg-accent/60">
              <img
                v-if="car.photo"
                :src="car.photo"
                :alt="`${car.name}, de ${car.author}`"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
              />
              <div v-else class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-accent via-accent/60 to-muted px-4 text-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-card text-primary shadow-sm">
                  <Car class="h-6 w-6" aria-hidden="true" />
                </span>
                <span class="text-xs font-medium text-muted-foreground">Sin foto todavía</span>
              </div>
            </div>
            <div class="flex items-start justify-between gap-3 p-4">
              <div class="min-w-0">
                <h2 class="truncate font-semibold text-foreground">{{ car.name }}</h2>
                <p class="truncate text-sm text-muted-foreground">{{ car.year }} · de {{ car.author }}</p>
              </div>
              <span class="flex shrink-0 items-center gap-1 text-sm tabular-nums text-muted-foreground">
                <Heart class="h-4 w-4" aria-hidden="true" /> {{ car.likes }}<span class="sr-only"> me gusta</span>
              </span>
            </div>
          </Link>
        </li>
      </ul>

      <div v-if="cars.prev_page_url || cars.next_page_url" class="flex justify-between gap-2">
        <Button v-if="cars.prev_page_url" as-child variant="outline" class="h-11"><Link :href="cars.prev_page_url">Anteriores</Link></Button>
        <Button v-if="cars.next_page_url" as-child variant="outline" class="ml-auto h-11"><Link :href="cars.next_page_url">Siguientes</Link></Button>
      </div>
    </div>
  </WebLayout>
</template>
