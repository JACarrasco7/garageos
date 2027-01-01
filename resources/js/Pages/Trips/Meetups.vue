<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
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
      <TripsNav current="meetups" />

      <BigButton :href="route('trips.meetups.create')">Organizar una quedada</BigButton>

      <SegmentedTabs label="Ver quedadas" :items="viewTabs" />

      <form class="flex flex-wrap items-end gap-2" @submit.prevent="search">
        <div class="w-full max-w-60 space-y-1">
          <Label for="city">Ciudad o provincia</Label>
          <Input id="city" v-model="query" type="search" maxlength="100" list="meetup-cities" placeholder="Ej. Huelva" class="h-11" />
          <datalist id="meetup-cities">
            <option v-for="option in cityOptions" :key="option" :value="option" />
          </datalist>
        </div>
        <Button type="submit" variant="outline" class="min-h-11">Buscar</Button>
        <Button v-if="city" type="button" variant="ghost" class="min-h-11" @click="clearCity">Quitar filtro</Button>
      </form>

      <PageCard>
        <div v-if="!meetups.length" class="flex flex-col items-center gap-4 py-6 text-center">
          <p class="text-[15px] text-muted-foreground">{{ emptyMessage }}</p>
          <Button v-if="city" type="button" variant="outline" class="min-h-11" @click="clearCity">Quitar filtro</Button>
          <Button v-else-if="tab === 'past'" type="button" variant="outline" class="min-h-11" @click="switchTab('upcoming')">Ver próximas quedadas</Button>
        </div>
        <ul v-else>
          <li v-for="meetup in meetups" :key="meetup.id">
            <Link
              :href="route('trips.meetups.show', meetup.id)"
              class="flex min-h-11 items-start gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
            >
              <img
                v-if="meetup.photo"
                :src="meetup.photo"
                :alt="`Foto de ${meetup.title}`"
                loading="lazy"
                class="h-16 w-20 shrink-0 rounded-[10px] object-cover"
              />
              <span class="min-w-0 flex-1">
                <span class="block break-words text-[17px] font-bold leading-snug text-foreground">{{ meetup.title }}</span>
                <span class="block text-[15px] text-muted-foreground first-letter:uppercase">{{ formatDateTime(meetup.starts_at) }}</span>
                <span class="block break-words text-[15px] text-muted-foreground">{{ meetup.place }}, {{ meetup.city }}</span>
              </span>
              <span class="shrink-0 text-right text-[15px] text-muted-foreground">
                <span class="block">{{ meetup.attendees_count }}{{ meetup.max_attendees ? ` de ${meetup.max_attendees}` : '' }} {{ meetup.attendees_count === 1 ? 'apuntado' : 'apuntados' }}</span>
                <span v-if="meetup.full" class="block font-bold text-destructive">Completa</span>
                <span v-if="meetup.going" class="block font-bold text-link">Vas</span>
              </span>
            </Link>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
