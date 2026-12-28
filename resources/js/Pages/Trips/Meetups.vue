<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import SegmentedTabs from '@/Components/SegmentedTabs.vue'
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
    full: boolean
    going: boolean
    photo: string | null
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

const viewTabs = computed(() => [
  { label: 'Próximas', active: props.tab === 'upcoming', onClick: () => switchTab('upcoming') },
  { label: 'Pasadas', active: props.tab === 'past', onClick: () => switchTab('past') },
])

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
        <Button as-child><Link :href="route('trips.meetups.create')">Organizar una</Link></Button>
      </div>

      <SegmentedTabs label="Ver quedadas" :items="viewTabs" />

      <form class="flex flex-wrap items-end gap-2" @submit.prevent="search">
        <div class="w-full max-w-60 space-y-1">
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
        <div v-if="!meetups.length" class="flex flex-col items-center gap-4 py-10 text-center">
          <p class="text-muted-foreground">{{ emptyMessage }}</p>
          <Button v-if="city" type="button" variant="outline" @click="clearCity">Quitar filtro</Button>
          <Button v-else-if="tab === 'past'" type="button" variant="outline" @click="switchTab('upcoming')">Ver próximas quedadas</Button>
          <Button v-else as-child><Link :href="route('trips.meetups.create')">Organizar una quedada</Link></Button>
        </div>
        <ul v-else class="divide-y divide-border pt-2">
          <li v-for="meetup in meetups" :key="meetup.id">
            <Link :href="route('trips.meetups.show', meetup.id)" class="flex justify-between gap-4 py-4">
              <img
                v-if="meetup.photo"
                :src="meetup.photo"
                :alt="`Foto de ${meetup.title}`"
                loading="lazy"
                class="h-20 w-28 shrink-0 rounded-lg object-cover"
              />
              <span class="min-w-0">
                <span class="block break-words font-medium text-foreground">{{ meetup.title }}</span>
                <span class="block text-sm text-muted-foreground first-letter:uppercase">{{ formatDateTime(meetup.starts_at) }}</span>
                <span class="block break-words text-sm text-muted-foreground">{{ meetup.place }}, {{ meetup.city }}</span>
              </span>
              <span class="shrink-0 text-right text-sm text-muted-foreground">
                <span class="block">{{ meetup.attendees_count }}{{ meetup.max_attendees ? ` de ${meetup.max_attendees}` : '' }} {{ meetup.attendees_count === 1 ? 'apuntado' : 'apuntados' }}</span>
                <span v-if="meetup.full" class="block font-medium text-destructive">Completa</span>
                <span v-if="meetup.going" class="block font-medium text-primary">Vas</span>
              </span>
            </Link>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
