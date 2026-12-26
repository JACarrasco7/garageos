<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import ListingCard, { type ListingCardData } from '@/Components/ListingCard.vue'
import { Button } from '@/Components/ui/button'

defineProps<{
  listings: (ListingCardData & { views: number })[]
  favorites: ListingCardData[]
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
        <p v-if="!listings.length" class="text-muted-foreground">No tienes ningún anuncio.</p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <ListingCard v-for="listing in listings" :key="listing.id" :listing="listing">
            <p class="text-sm text-muted-foreground">
              {{ listing.expired && listing.status === 'active' ? 'Caducado: edítalo y guarda para renovarlo' : statuses[listing.status] }}
              · {{ listing.views }} {{ listing.views === 1 ? 'visita' : 'visitas' }}
            </p>
          </ListingCard>
        </div>
      </section>

      <section class="space-y-4">
        <h2 class="text-xl font-semibold">Favoritos</h2>
        <p v-if="!favorites.length" class="text-muted-foreground">
          Guarda anuncios desde el <Link :href="route('marketplace.index')" class="text-primary underline">mercado</Link> para compararlos.
        </p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <ListingCard v-for="listing in favorites" :key="listing.id" :listing="listing" />
        </div>
      </section>
    </div>
  </WebLayout>
</template>
