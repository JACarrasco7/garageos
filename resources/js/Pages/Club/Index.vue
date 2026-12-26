<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Car, Heart } from 'lucide-vue-next'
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
</script>

<template>
  <Head title="Club" />

  <WebLayout>
    <template #header>Club</template>

    <div class="mx-auto max-w-5xl space-y-6">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <form class="flex min-w-64 flex-1 items-end gap-2" @submit.prevent="find">
          <div class="max-w-sm flex-1 space-y-1">
            <Label for="search">Marca o modelo</Label>
            <Input id="search" v-model="search" type="search" maxlength="100" placeholder="Golf, Brera, 206…" />
          </div>
          <Button type="submit" variant="outline">Buscar</Button>
        </form>
        <div class="flex flex-wrap gap-2">
          <Button v-for="vehicle in mine.slice(0, 3)" :key="vehicle.id" as-child>
            <Link :href="route('club.edit', vehicle.id)">Enseñar mi {{ vehicle.brand }} {{ vehicle.model }}</Link>
          </Button>
        </div>
      </div>

      <div v-if="!cars.data.length" class="py-16 text-center">
        <Car class="mx-auto mb-4 h-10 w-10 text-muted-foreground" />
        <h2 class="text-lg font-semibold">{{ props.search ? 'Nadie ha enseñado uno así' : 'Estrena el club' }}</h2>
        <p class="mt-1 text-sm text-muted-foreground">Aquí cada uno enseña su coche: fotos, qué le ha hecho y por qué.</p>
      </div>

      <ul v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="car in cars.data" :key="car.id">
          <Link :href="route('club.show', car.id)" class="group block overflow-hidden rounded-xl border border-border bg-card transition-colors hover:border-primary">
            <div class="aspect-[4/3] bg-muted">
              <img v-if="car.photo" :src="car.photo" :alt="car.name" loading="lazy" class="h-full w-full object-cover" />
              <span v-else class="flex h-full items-center justify-center"><Car class="h-10 w-10 text-muted-foreground" /></span>
            </div>
            <div class="flex items-start justify-between gap-3 p-4">
              <div class="min-w-0">
                <h2 class="truncate font-semibold">{{ car.name }}</h2>
                <p class="truncate text-sm text-muted-foreground">{{ car.year }}, de {{ car.author }}</p>
              </div>
              <span v-if="car.likes" class="flex shrink-0 items-center gap-1 text-sm tabular-nums text-muted-foreground">
                <Heart class="h-4 w-4" aria-hidden="true" /> {{ car.likes }}<span class="sr-only"> me gusta</span>
              </span>
            </div>
          </Link>
        </li>
      </ul>

      <div v-if="cars.prev_page_url || cars.next_page_url" class="flex justify-between">
        <Button v-if="cars.prev_page_url" as-child variant="outline"><Link :href="cars.prev_page_url">Anteriores</Link></Button>
        <Button v-if="cars.next_page_url" as-child variant="outline" class="ml-auto"><Link :href="cars.next_page_url">Siguientes</Link></Button>
      </div>
    </div>
  </WebLayout>
</template>
