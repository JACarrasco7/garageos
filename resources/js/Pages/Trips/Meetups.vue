<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import TripsNav from '@/Components/TripsNav.vue'
import { Button } from '@/Components/ui/button'
import { formatDateTime } from '@/lib/trips'

defineProps<{
  meetups: {
    id: number
    title: string
    place: string
    city: string
    starts_at: string
    max_attendees: number | null
    attendees_count: number
    going: boolean
  }[]
}>()
</script>

<template>
  <Head title="Quedadas" />

  <WebLayout>
    <template #header>Quedadas</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <TripsNav current="meetups" />
        <Button as-child size="sm"><Link :href="route('trips.meetups.create')">Organizar una</Link></Button>
      </div>

      <PageCard>
        <p v-if="!meetups.length" class="py-10 text-center text-muted-foreground">No hay quedadas a la vista. Organiza la primera.</p>
        <ul v-else class="divide-y divide-border pt-2">
          <li v-for="meetup in meetups" :key="meetup.id">
            <Link :href="route('trips.meetups.show', meetup.id)" class="flex justify-between gap-4 py-4">
              <span>
                <span class="block font-medium text-foreground">{{ meetup.title }}</span>
                <span class="block text-sm text-muted-foreground first-letter:uppercase">{{ formatDateTime(meetup.starts_at) }}</span>
                <span class="block text-sm text-muted-foreground">{{ meetup.place }}, {{ meetup.city }}</span>
              </span>
              <span class="shrink-0 text-right text-sm text-muted-foreground">
                <span class="block">{{ meetup.attendees_count }}{{ meetup.max_attendees ? ` de ${meetup.max_attendees}` : '' }} {{ meetup.attendees_count === 1 ? 'apuntado' : 'apuntados' }}</span>
                <span v-if="meetup.going" class="block font-medium text-primary">Vas</span>
              </span>
            </Link>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
