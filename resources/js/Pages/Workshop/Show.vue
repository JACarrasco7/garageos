<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import WorkshopMap, { type Place } from '@/Components/WorkshopMap.vue'
import { formatDate } from '@/lib/format'

const props = defineProps<{
  workshop: {
    id: number
    name: string
    city: string | null
    province: string | null
    address: string | null
    phone: string | null
    email: string | null
    description: string | null
    services: string[]
    rating: number | null
    reviews_count: number
    is_verified: boolean
    place: Place | null
  }
  reviews: { id: number; rating: number; comment: string | null; author: string; date: string; is_client: boolean }[]
  myReview: { rating: number; comment: string | null } | null
  canReview: boolean
}>()

const place = [props.workshop.address, props.workshop.city, props.workshop.province].filter(Boolean).join(', ')
// Con el punto marcado se va exacto; sin él, se busca por nombre y dirección.
const mapQuery = props.workshop.place ? `${props.workshop.place.lat},${props.workshop.place.lng}` : `${props.workshop.name}, ${place}`
const form = useForm({ rating: props.myReview?.rating ?? 0, comment: props.myReview?.comment ?? '' })
const save = () => form.post(route('workshops.review', props.workshop.id), { preserveScroll: true })
</script>

<template>
  <Head :title="workshop.name" />

  <PublicLayout>
    <div class="mx-auto max-w-3xl space-y-8 px-4 py-8">
      <Link :href="route('workshops.public')" class="block w-fit text-sm text-primary underline">Todos los talleres</Link>
      <p v-if="!workshop.is_verified" class="rounded-lg bg-muted p-3 text-sm">Pendiente de comprobar: aún no sale en el directorio.</p>

      <header class="space-y-2">
        <h1 class="text-4xl font-bold">{{ workshop.name }}</h1>
        <p>
          <a
            :href="`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(mapQuery)}`"
            target="_blank"
            rel="noopener"
            class="underline"
          >{{ place }}</a>
        </p>
        <p class="flex flex-wrap gap-4">
          <a v-if="workshop.phone" :href="`tel:${workshop.phone.replace(/\s/g, '')}`" class="text-primary underline">{{ workshop.phone }}</a>
          <a v-if="workshop.email" :href="`mailto:${workshop.email}`" class="text-primary underline">{{ workshop.email }}</a>
        </p>
      </header>

      <WorkshopMap v-if="workshop.place" :places="[workshop.place]" />

      <p v-if="workshop.description" class="whitespace-pre-line leading-relaxed">{{ workshop.description }}</p>
      <p v-if="workshop.services.length"><strong>Servicios:</strong> {{ workshop.services.join(', ') }}</p>

      <section class="space-y-4">
        <h2 class="text-2xl font-semibold">
          Opiniones
          <span v-if="workshop.rating !== null" class="text-lg font-normal text-muted-foreground">
            {{ workshop.rating.toLocaleString('es-ES') }} de 5
          </span>
        </h2>
        <p v-if="!reviews.length" class="text-muted-foreground">Todavía no hay ninguna.</p>
        <ul class="divide-y divide-border">
          <li v-for="review in reviews" :key="review.id" class="space-y-1 py-4">
            <p>
              <strong>{{ review.rating }} de 5</strong> · {{ review.author }} · {{ formatDate(review.date) }}
              <span v-if="review.is_client" class="text-sm font-medium text-primary">· Cliente confirmado</span>
            </p>
            <p v-if="review.comment" class="whitespace-pre-line break-words">{{ review.comment }}</p>
          </li>
        </ul>
      </section>

      <form v-if="canReview" class="space-y-4 rounded-xl border border-border bg-card p-6" @submit.prevent="save">
        <fieldset>
          <legend class="mb-2 text-lg font-semibold">{{ myReview ? 'Tu opinión' : '¿Has ido a este taller?' }}</legend>
          <div class="flex gap-2">
            <label
              v-for="value in 5"
              :key="value"
              class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg border border-border has-[:checked]:bg-primary has-[:checked]:text-primary-foreground has-[:focus-visible]:ring-2"
            >
              <input v-model="form.rating" type="radio" name="rating" :value="value" class="sr-only" :aria-label="`${value} de 5`" />
              {{ value }}
            </label>
          </div>
          <p v-if="form.errors.rating" class="mt-2 text-sm text-destructive">Elige una nota del 1 al 5.</p>
        </fieldset>
        <div class="space-y-1">
          <Label for="comment">Cuéntalo (opcional)</Label>
          <Textarea id="comment" v-model="form.comment" rows="3" maxlength="500" />
        </div>
        <Button type="submit" :disabled="form.processing || !form.rating">Guardar opinión</Button>
      </form>
    </div>
  </PublicLayout>
</template>
