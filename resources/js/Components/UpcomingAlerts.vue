<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { CalendarPlus } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { formatDate, formatKm, today } from '@/lib/format'

const props = defineProps<{
  items: {
    id: number
    vehicle_id: number
    title: string
    date: string | null
    km: number | null
    km_left: number | null
    stage: 'proxima' | 'vencida' | null
  }[]
  mobile?: boolean
}>()

const vehicleUrl = (id: number) => route(props.mobile ? 'mobile.vehicles.show' : 'vehicles.show', id) + '#alerts'

const relative = new Intl.RelativeTimeFormat('es', { numeric: 'auto' })
const timeLeft = (date: string) => {
  const days = Math.round((Date.parse(date) - Date.parse(today())) / 86_400_000)
  if (Math.abs(days) < 45) return relative.format(days, 'day')
  if (Math.abs(days) < 700) return relative.format(Math.round(days / 30.4), 'month')
  return relative.format(Math.round(days / 365), 'year')
}
const kmLeft = (left: number) => (left > 0 ? `faltan ${formatKm(left)}` : left === 0 ? 'toca ya' : `pasado ${formatKm(-left)}`)
</script>

<template>
  <section class="rounded-xl border border-border bg-card p-5" aria-labelledby="upcoming">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="upcoming" class="text-lg font-semibold">Lo que viene</h2>
      <Button v-if="items.some((item) => item.date)" as-child size="sm" variant="outline">
        <a :href="route('alerts.calendar')"><CalendarPlus class="h-4 w-4" /> Pasar a mi calendario</a>
      </Button>
    </div>
    <p v-if="!items.length" class="mt-3 text-sm text-muted-foreground">
      Nada con fecha todavía. Pon la ITV, el seguro o el aceite en la pestaña Avisos de cada coche.
    </p>
    <ul v-else class="mt-2 divide-y divide-border">
      <li v-for="item in items" :key="item.id">
        <Link :href="vehicleUrl(item.vehicle_id)" class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 py-3 text-sm hover:underline">
          <span class="font-medium">{{ item.title }}</span>
          <span class="tabular-nums" :class="item.stage === 'vencida' ? 'text-destructive' : 'text-muted-foreground'">
            <template v-if="item.date">{{ formatDate(item.date) }}, {{ timeLeft(item.date) }}</template>
            <template v-if="item.date && item.km_left !== null"> · </template>
            <template v-if="item.km_left !== null">{{ kmLeft(item.km_left) }}</template>
          </span>
        </Link>
      </li>
    </ul>
  </section>
</template>
