<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import TripsNav from '@/Components/TripsNav.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatDateTime } from '@/lib/trips'

type Tab = 'upcoming' | 'past'

const props = defineProps<{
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
  tab: Tab
  city: string | null
  cityOptions: string[]
}>()

const query = ref(props.city ?? '')

const go = (tab: Tab, city: string) => {
  router.get(
    route('trips.meetups.index'),
    {
      ...(tab !== 'upcoming' && { tab }),
      ...(city && { city }),
    },
    { preserveState: true, preserveScroll: true },
  )
}

const switchTab = (tab: Tab) => go(tab, props.city ?? '')
const search = () => go(props.tab, query.value.trim())
const clearCity = () => {
  query.value = ''
  go(props.tab, '')
}

const emptyMessage = computed(() => {
  if (props.tab === 'past') return props.city ? 'No hay quedadas pasadas con ese filtro.' : 'Todavía no hay quedadas pasadas.'
  return props.city ? 'No hay quedadas próximas con ese filtro.' : 'No hay quedadas a la vista. Organiza la primera.'
})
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

      <div class="flex gap-2" role="group" aria-label="Ver quedadas">
        <Button type="button" size="sm" :variant="tab === 'upcoming' ? 'default' : 'outline'" :aria-pressed="tab === 'upcoming'" @click="switchTab('upcoming')">Próximas</Button>
        <Button type="button" size="sm" :variant="tab === 'past' ? 'default' : 'outline'" :aria-pressed="tab === 'past'" @click="switchTab('past')">Pasadas</Button>
      </div>

      <form class="flex items-end gap-2" @submit.prevent="search">
        <div class="flex-1 space-y-1">
          <Label for="city">Ciudad o provincia</Label>
          <Input id="city" v-model="query" type="search" maxlength="100" list="meetup-cities" placeholder="Ej. Huelva" />
          <datalist id="meetup-cities">
            <option v-for="option in cityOptions" :key="option" :value="option" />
          </datalist>
        </div>
        <Button type="submit" variant="outline">Buscar</Button>
        <Button v-if="city" type="button" variant="ghost" @click="clearCity">Quitar filtro</Button>
      </form>

      <PageCard>
        <p v-if="!meetups.length" class="py-10 text-center text-muted-foreground">{{ emptyMessage }}</p>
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
