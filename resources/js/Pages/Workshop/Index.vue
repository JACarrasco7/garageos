<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import WorkshopMap, { type Place } from '@/Components/WorkshopMap.vue'

const props = defineProps<{
  workshops: {
    data: { id: number; name: string; city: string | null; province: string | null; rating: number | null; reviews_count: number }[]
    prev_page_url: string | null
    next_page_url: string | null
  }
  search: string | null
  places: Place[]
}>()

const query = ref(props.search ?? '')
const find = () => router.get(route('workshops.public'), query.value ? { search: query.value } : {}, { preserveState: true })
</script>

<template>
  <Head title="Talleres">
    <meta name="description" content="Talleres que confirman los trabajos que hacen, con opiniones de sus clientes." />
  </Head>

  <PublicLayout>
    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8">
      <h1 class="text-4xl font-bold">Talleres</h1>
      <p class="text-lg text-muted-foreground">Pueden confirmar en tu historial los trabajos que te hacen.</p>

      <form class="flex items-end gap-2" @submit.prevent="find">
        <div class="flex-1 space-y-1">
          <Label for="search">Nombre, ciudad o provincia</Label>
          <Input id="search" v-model="query" type="search" maxlength="100" />
        </div>
        <Button type="submit">Buscar</Button>
      </form>

      <WorkshopMap v-if="places.length" :places="places" linked />

      <p v-if="!workshops.data.length" class="py-8 text-muted-foreground">Todavía no hay talleres aquí.</p>
      <ul v-else class="divide-y divide-border">
        <li v-for="workshop in workshops.data" :key="workshop.id">
          <Link :href="route('workshops.public.show', workshop.id)" class="flex justify-between gap-4 py-5">
            <span>
              <span class="block text-lg font-semibold">{{ workshop.name }}</span>
              <span class="text-muted-foreground">{{ [workshop.city, workshop.province].filter(Boolean).join(', ') }}</span>
            </span>
            <span class="shrink-0 text-right text-muted-foreground">
              <template v-if="workshop.rating !== null">
                <strong class="text-foreground">{{ workshop.rating.toLocaleString('es-ES') }}</strong> de 5
                <span class="block text-sm">{{ workshop.reviews_count }} {{ workshop.reviews_count === 1 ? 'opinión' : 'opiniones' }}</span>
              </template>
              <template v-else>Sin opiniones</template>
            </span>
          </Link>
        </li>
      </ul>

      <div v-if="workshops.prev_page_url || workshops.next_page_url" class="flex justify-between">
        <Button v-if="workshops.prev_page_url" as-child variant="outline"><Link :href="workshops.prev_page_url">Anteriores</Link></Button>
        <Button v-if="workshops.next_page_url" as-child variant="outline" class="ml-auto"><Link :href="workshops.next_page_url">Siguientes</Link></Button>
      </div>

      <p class="border-t border-border pt-6">
        ¿Tienes un taller?
        <Link :href="route('workshops.mine')" class="text-primary underline">Date de alta</Link>
      </p>
    </div>
  </PublicLayout>
</template>
