<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import ListingCard, { type ListingCardData } from '@/Components/ListingCard.vue'
import { Button } from '@/Components/ui/button'

interface Page<T> {
  data: T[]
  prev_page_url: string | null
  next_page_url: string | null
}

defineProps<{
  listings: Page<ListingCardData & { views: number }>
  favorites: Page<ListingCardData>
}>()

const statuses: Record<string, string> = {
  active: 'Publicado',
  reserved: 'Reservado',
  sold: 'Vendido',
  draft: 'Borrador',
  expired: 'Caducado',
}
</script>

<template>
  <Head title="Mis anuncios" />

  <WebLayout>
    <template #header>Mis anuncios y favoritos</template>

    <div class="space-y-10">
      <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-xl font-semibold">Mis anuncios</h2>
          <Button as-child size="sm"><Link :href="route('marketplace.create')">Vender un coche</Link></Button>
        </div>
        <p v-if="!listings.data.length" class="text-muted-foreground">No tienes ningún anuncio.</p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <ListingCard v-for="listing in listings.data" :key="listing.id" :listing="listing">
            <p class="text-sm text-muted-foreground">
              {{ listing.expired && listing.status === 'active' ? 'Caducado: edítalo y guarda para renovarlo' : statuses[listing.status] }}
              · {{ listing.views }} {{ listing.views === 1 ? 'visita' : 'visitas' }}
            </p>
          </ListingCard>
        </div>
        <div v-if="listings.prev_page_url || listings.next_page_url" class="flex justify-between pt-3">
          <Button v-if="listings.prev_page_url" as-child variant="outline" size="sm"><Link :href="listings.prev_page_url">Anteriores</Link></Button>
          <Button v-if="listings.next_page_url" as-child variant="outline" size="sm" class="ml-auto"><Link :href="listings.next_page_url">Siguientes</Link></Button>
        </div>
      </section>

      <section class="space-y-4">
        <h2 class="text-xl font-semibold">Favoritos</h2>
        <p v-if="!favorites.data.length" class="text-muted-foreground">
          Guarda anuncios desde el <Link :href="route('marketplace.index')" class="text-primary underline">mercado</Link> para compararlos.
        </p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <ListingCard v-for="listing in favorites.data" :key="listing.id" :listing="listing" />
        </div>
        <div v-if="favorites.prev_page_url || favorites.next_page_url" class="flex justify-between pt-3">
          <Button v-if="favorites.prev_page_url" as-child variant="outline" size="sm"><Link :href="favorites.prev_page_url">Anteriores</Link></Button>
          <Button v-if="favorites.next_page_url" as-child variant="outline" size="sm" class="ml-auto"><Link :href="favorites.next_page_url">Siguientes</Link></Button>
        </div>
      </section>
    </div>
  </WebLayout>
</template>
