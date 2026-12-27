<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import type { ListingCardData } from '@/Components/ListingCard.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { formatDate, formatKm } from '@/lib/format'
import { fuelTypes } from '@/lib/vehicle'
import { useConfirm } from '@/Composables/useConfirm'

const props = defineProps<{
  listing: ListingCardData & {
    description: string
    seller: string
    photos: string[]
    power_hp: number | null
    transmission: string | null
  }
  isOwner: boolean
  isFavorite: boolean
  historyUrl: string | null
  summary: { entries: number; with_invoice: number; first_date: string | null; km_consistent: boolean } | null
}>()

const price = computed(() =>
  Number(props.listing.price).toLocaleString('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 }),
)
const facts = computed(() =>
  [
    props.listing.year,
    props.listing.current_km && formatKm(props.listing.current_km),
    props.listing.fuel_type && (fuelTypes[props.listing.fuel_type] ?? props.listing.fuel_type),
    props.listing.transmission,
    props.listing.power_hp && `${props.listing.power_hp} CV`,
  ].filter(Boolean),
)

const form = useForm({ listing_id: props.listing.id, message: '' })
const send = () => form.post(route('messaging.store'))
const favorite = () => router.post(route('marketplace.favorite', props.listing.id), {}, { preserveScroll: true })
const { confirm } = useConfirm()

const remove = async () => {
  const confirmed = await confirm({
    title: 'Borrar anuncio',
    message: '¿Borrar este anuncio?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('marketplace.destroy', props.listing.id))
}
</script>

<template>
  <Head :title="listing.title" />

  <WebLayout>
    <template #header>{{ listing.title }}</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <Link :href="route('marketplace.index')" class="block w-fit text-sm text-primary underline">Volver al mercado</Link>

      <p v-if="listing.status !== 'active' || listing.expired" class="rounded-lg bg-muted p-3 text-sm">
        Este anuncio no está publicado: solo lo ves tú.
      </p>

      <div v-if="listing.photos.length" class="flex snap-x gap-3 overflow-x-auto pb-2">
        <img
          v-for="(photo, index) in listing.photos"
          :key="photo"
          :src="photo"
          :alt="`${listing.title}, foto ${index + 1}`"
          :loading="index ? 'lazy' : 'eager'"
          class="h-72 max-w-[90%] shrink-0 snap-start rounded-xl object-cover"
        />
      </div>

      <PageCard>
        <div class="space-y-4 pt-5">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <p class="text-3xl font-semibold tabular-nums">{{ price }}</p>
              <p v-if="listing.is_negotiable" class="text-sm text-muted-foreground">Precio negociable</p>
            </div>
            <Button v-if="!isOwner" size="sm" variant="outline" @click="favorite">
              {{ isFavorite ? 'Quitar de favoritos' : 'Guardar' }}
            </Button>
            <div v-else class="flex gap-2">
              <Button as-child size="sm"><Link :href="route('marketplace.edit', listing.id)">Editar</Link></Button>
              <Button size="sm" variant="ghost" @click="remove">Borrar</Button>
            </div>
          </div>
          <p class="first-letter:uppercase">{{ facts.join(' · ') }}</p>
          <p class="whitespace-pre-line leading-relaxed">{{ listing.description }}</p>
          <p class="text-sm text-muted-foreground">
            {{ listing.location_city }}, {{ listing.location_region }} · Vende {{ listing.seller }}
          </p>
        </div>
      </PageCard>

      <PageCard title="Historial del coche">
        <template v-if="summary && historyUrl">
          <ul class="mb-4 space-y-1 text-sm">
            <li>{{ summary.entries }} {{ summary.entries === 1 ? 'trabajo apuntado' : 'trabajos apuntados' }}, {{ summary.with_invoice }} con factura.</li>
            <li v-if="summary.first_date">Hay datos desde el {{ formatDate(summary.first_date) }}.</li>
            <li :class="{ 'text-destructive': !summary.km_consistent }">
              {{ summary.km_consistent ? 'Los kilómetros van en orden.' : 'Hay kilómetros que no cuadran entre sí.' }}
            </li>
          </ul>
          <Button as-child size="sm" variant="outline">
            <a :href="historyUrl" target="_blank" rel="noopener">Ver el historial completo</a>
          </Button>
        </template>
        <p v-else class="text-sm text-muted-foreground">
          {{
            isOwner
              ? 'No estás enseñando el historial. Actívalo en la ficha del coche, en «Compartir».'
              : 'El vendedor no ha compartido el historial. Pídeselo antes de ir a verlo.'
          }}
        </p>
      </PageCard>

      <PageCard v-if="!isOwner" title="Escribir al vendedor">
        <form class="space-y-3" @submit.prevent="send">
          <Label for="message" class="sr-only">Mensaje</Label>
          <Textarea id="message" v-model="form.message" rows="3" maxlength="2000" placeholder="Hola, ¿cuándo lo podría ver?" required />
          <p v-if="form.errors.message" class="text-sm text-destructive">{{ form.errors.message }}</p>
          <Button type="submit" :disabled="form.processing">Enviar</Button>
          <p class="text-xs text-muted-foreground">
            No adelantes dinero sin haber visto el coche y su documentación.
          </p>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
