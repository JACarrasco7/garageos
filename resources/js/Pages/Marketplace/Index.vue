<script setup lang="ts">
import { reactive } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import ListingCard, { type ListingCardData } from '@/Components/ListingCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

const props = defineProps<{
  listings: { data: ListingCardData[]; prev_page_url: string | null; next_page_url: string | null; total: number }
  filters: { search?: string; max_price?: string; max_km?: string; year_from?: string; with_history?: boolean | string }
}>()

const form = reactive({
  search: props.filters.search ?? '',
  max_price: props.filters.max_price ?? '',
  max_km: props.filters.max_km ?? '',
  year_from: props.filters.year_from ?? '',
  with_history: Boolean(Number(props.filters.with_history ?? 0)),
})

const search = () => {
  const filled = Object.entries({ ...form, with_history: form.with_history ? 1 : '' }).filter(([, value]) => value !== '')
  router.get(route('marketplace.index'), Object.fromEntries(filled), { preserveState: true, preserveScroll: true })
}
</script>

<template>
  <Head title="Mercado" />

  <WebLayout>
    <template #header>Mercado</template>

    <div class="space-y-6">
      <div class="flex flex-wrap justify-between gap-3">
        <div class="flex flex-wrap gap-2">
          <Button as-child size="sm" variant="outline"><Link :href="route('marketplace.my-listings')">Mis anuncios y favoritos</Link></Button>
          <Button as-child size="sm" variant="outline"><Link :href="route('messaging.index')">Mensajes</Link></Button>
        </div>
        <Button as-child size="sm"><Link :href="route('marketplace.create')">Vender un coche</Link></Button>
      </div>

      <PageCard>
        <form class="grid grid-cols-2 items-end gap-3 pt-5 md:grid-cols-6" @submit.prevent="search">
          <div class="col-span-2 space-y-1">
            <Label for="search">Marca, modelo o ciudad</Label>
            <Input id="search" v-model="form.search" type="search" maxlength="100" />
          </div>
          <div class="space-y-1">
            <Label for="max_price">Precio máximo</Label>
            <Input id="max_price" v-model="form.max_price" type="number" inputmode="numeric" min="0" />
          </div>
          <div class="space-y-1">
            <Label for="max_km">Km máximos</Label>
            <Input id="max_km" v-model="form.max_km" type="number" inputmode="numeric" min="0" />
          </div>
          <div class="space-y-1">
            <Label for="year_from">Desde el año</Label>
            <Input id="year_from" v-model="form.year_from" type="number" inputmode="numeric" min="1900" />
          </div>
          <Button type="submit">Buscar</Button>
          <label class="col-span-2 flex items-center gap-2 text-sm md:col-span-6">
            <input v-model="form.with_history" type="checkbox" @change="search" />
            Solo los que enseñan su historial
          </label>
        </form>
      </PageCard>

      <p v-if="!listings.data.length" class="py-10 text-center text-muted-foreground">No hay coches con esa búsqueda.</p>
      <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <ListingCard v-for="listing in listings.data" :key="listing.id" :listing="listing" />
      </div>

      <div v-if="listings.prev_page_url || listings.next_page_url" class="flex justify-between">
        <Button v-if="listings.prev_page_url" as-child variant="outline"><Link :href="listings.prev_page_url">Anteriores</Link></Button>
        <Button v-if="listings.next_page_url" as-child variant="outline" class="ml-auto"><Link :href="listings.next_page_url">Siguientes</Link></Button>
      </div>
    </div>
  </WebLayout>
</template>
