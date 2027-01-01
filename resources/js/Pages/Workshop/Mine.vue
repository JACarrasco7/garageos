<script setup lang="ts">
import { computed, defineAsyncComponent } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import PageCard from '@/Components/PageCard.vue'
import PaginationNav from '@/Components/PaginationNav.vue'
import QuoteResponseForm from '@/Components/QuoteResponseForm.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { euros, formatDate, formatKm } from '@/lib/format'
import { maintenanceTypes } from '@/lib/maintenance'
import { quoteStatusVariant, workshopQuoteStatusLabel, type QuoteStatus } from '@/lib/quotes'
import { engineDescription } from '@/lib/vehicle'

// Leaflet solo se descarga si hay talleres que enseñar en el mapa.
const WorkshopMap = defineAsyncComponent(() => import('@/Components/WorkshopMap.vue'))

type QuoteVehicle = {
  brand: string
  model: string
  year: number | null
  fuel_type: string | null
  engine_cc: number | null
  power_hp: number | null
  km: number | null
  plate: string | null
  vin: string | null
}

type Quote = {
  id: number
  client: string
  work_type: string
  message: string
  status: QuoteStatus
  amount: number | null
  response_note: string | null
  decline_reason: string | null
  valid_until: string | null
  is_expired: boolean
  date: string
  answered_date: string | null
  vehicle: QuoteVehicle
}

const props = defineProps<{
  workshop: {
    id: number
    name: string
    address: string | null
    city: string | null
    province: string | null
    phone: string | null
    email: string | null
    website: string | null
    opening_hours: string | null
    description: string | null
    services: string
    brands: string
    is_verified: boolean
    lat: number | null
    lng: number | null
  } | null
  jobs: { id: number; title: string; service_date: string; km_at_service: number; is_verified: boolean; vehicle: string; plate: string }[]
  quotes: {
    data: Quote[]
    links: { url: string | null; label: string; active: boolean }[]
  } | null
}>()

const vehicleLine = (vehicle: QuoteVehicle) =>
  [
    `${vehicle.brand} ${vehicle.model}${vehicle.year ? ` (${vehicle.year})` : ''}`,
    engineDescription(vehicle.fuel_type, vehicle.engine_cc, vehicle.power_hp),
    vehicle.km !== null ? formatKm(vehicle.km) : '',
  ]
    .filter(Boolean)
    .join(' · ')

const fields = [
  { name: 'name', label: 'Nombre', required: true, max: 100 },
  { name: 'address', label: 'Dirección', required: true, max: 200 },
  { name: 'city', label: 'Ciudad', required: true, max: 100 },
  { name: 'province', label: 'Provincia', required: false, max: 100 },
  { name: 'phone', label: 'Teléfono', required: true, max: 20 },
  { name: 'email', label: 'Correo público', required: false, max: 150 },
  { name: 'website', label: 'Web', required: false, max: 255 },
] as const

const form = useForm({
  name: props.workshop?.name ?? '',
  address: props.workshop?.address ?? '',
  city: props.workshop?.city ?? '',
  province: props.workshop?.province ?? '',
  phone: props.workshop?.phone ?? '',
  email: props.workshop?.email ?? '',
  website: props.workshop?.website ?? '',
  opening_hours: props.workshop?.opening_hours ?? '',
  description: props.workshop?.description ?? '',
  services: props.workshop?.services ?? '',
  brands: props.workshop?.brands ?? '',
  lat: props.workshop?.lat ?? null,
  lng: props.workshop?.lng ?? null,
})
const places = computed(() =>
  form.lat === null || form.lng === null ? [] : [{ name: form.name || 'Mi taller', lat: form.lat, lng: form.lng }],
)
const pick = (lat: number | null, lng: number | null) => Object.assign(form, { lat, lng })
const save = () => form.post(route('workshops.save'), { preserveScroll: true })
const answer = (id: number, done: boolean) => router.put(route('workshops.confirm', id), { done }, { preserveScroll: true })
</script>

<template>
  <Head title="Mi taller" />

  <WebLayout>
    <template #header>Mi taller</template>

    <div class="mx-auto max-w-3xl space-y-6">
      <div v-if="workshop && !workshop.is_verified" class="rounded-[10px] border border-border bg-card px-4 py-3">
        <p class="text-[15px] font-bold text-foreground">En revisión</p>
        <p class="text-[15px] text-muted-foreground">
          Estamos comprobando los datos. Cuando estén, saldrás en el directorio y podrás confirmar trabajos.
        </p>
      </div>

      <PageCard v-if="workshop?.is_verified" title="Trabajos que te atribuyen">
        <p v-if="!jobs.length" class="text-[15px] text-muted-foreground">
          Cuando un cliente apunte un trabajo tuyo, te pediremos que lo confirmes aquí.
        </p>
        <ul v-else>
          <li
            v-for="job in jobs"
            :key="job.id"
            class="flex flex-wrap items-center justify-between gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
          >
            <div class="min-w-0">
              <p class="text-[17px] font-bold leading-snug text-foreground">{{ job.title }}</p>
              <p class="text-[15px] text-muted-foreground">
                {{ job.vehicle }} · {{ job.plate }} · {{ formatDate(job.service_date) }} · {{ formatKm(job.km_at_service) }}
              </p>
            </div>
            <p v-if="job.is_verified" class="text-[15px] font-bold text-link">Confirmado</p>
            <div v-else class="flex flex-wrap gap-2">
              <Button size="sm" class="min-h-11" @click="answer(job.id, true)">Lo hicimos</Button>
              <Button size="sm" variant="outline" class="min-h-11" @click="answer(job.id, false)">No es nuestro</Button>
            </div>
          </li>
        </ul>
      </PageCard>

      <PageCard v-if="quotes" title="Presupuestos que te piden">
        <p v-if="!quotes.data.length" class="text-[15px] text-muted-foreground">
          Todavía no te ha pedido presupuesto nadie. Cuando alguien te lo pida, lo verás aquí y podrás contestarle.
        </p>
        <ul v-else>
          <li
            v-for="quote in quotes.data"
            :key="quote.id"
            class="space-y-2 border-t border-rule-soft py-4 first:border-t-2 first:border-rule first:pt-0 last:pb-0"
          >
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="min-w-0 space-y-0.5">
                <p class="text-[17px] font-bold leading-snug text-foreground">
                  {{ quote.client }} · {{ maintenanceTypes[quote.work_type] ?? quote.work_type }}
                </p>
                <p class="text-[15px] text-muted-foreground">{{ vehicleLine(quote.vehicle) }}</p>
                <p v-if="quote.vehicle.plate" class="text-[15px] text-muted-foreground">Matrícula: {{ quote.vehicle.plate }}</p>
                <p v-if="quote.vehicle.vin" class="text-[15px] text-muted-foreground">Bastidor: {{ quote.vehicle.vin }}</p>
              </div>
              <div class="flex shrink-0 flex-wrap items-center gap-2">
                <Badge :variant="quoteStatusVariant(quote.status, quote.is_expired)">
                  {{ workshopQuoteStatusLabel(quote.status, quote.is_expired) }}
                </Badge>
                <span class="text-[15px] text-muted-foreground">{{ formatDate(quote.date) }}</span>
              </div>
            </div>
            <p class="whitespace-pre-line break-words">{{ quote.message }}</p>
            <QuoteResponseForm v-if="quote.status === 'pending'" :quote-id="quote.id" />
            <div v-else class="space-y-1 border-t border-rule-soft pt-2 text-[15px]">
              <template v-if="['answered', 'accepted', 'rejected', 'done'].includes(quote.status)">
                <p class="font-bold text-foreground">
                  {{ quote.amount !== null ? euros(quote.amount) : '' }}
                  <span v-if="quote.answered_date" class="font-normal text-muted-foreground"> · {{ formatDate(quote.answered_date) }}</span>
                </p>
                <p v-if="quote.valid_until" class="text-muted-foreground">
                  Válido hasta el {{ formatDate(quote.valid_until) }}.
                </p>
                <p v-if="quote.response_note" class="whitespace-pre-line break-words">{{ quote.response_note }}</p>
              </template>
              <template v-else-if="quote.status === 'declined'">
                <p class="text-muted-foreground">Le has dicho al cliente que no puedes hacerlo.</p>
                <p v-if="quote.decline_reason" class="whitespace-pre-line break-words">{{ quote.decline_reason }}</p>
              </template>
              <p v-else-if="quote.status === 'cancelled'" class="text-muted-foreground">
                El cliente ha anulado esta petición.
              </p>
            </div>
          </li>
        </ul>
        <PaginationNav :links="quotes.links" />
      </PageCard>

      <PageCard :title="workshop ? 'Datos del taller' : 'Da de alta tu taller'">
        <form class="space-y-5" @submit.prevent="save">
          <div class="grid gap-4 sm:grid-cols-2">
            <div v-for="field in fields" :key="field.name" class="space-y-2">
              <Label :for="field.name">{{ field.label }}</Label>
              <Input :id="field.name" v-model="form[field.name]" :maxlength="field.max" :required="field.required" class="h-11" />
              <p v-if="form.errors[field.name]" class="text-sm text-destructive">{{ form.errors[field.name] }}</p>
            </div>
          </div>
          <div class="space-y-2">
            <Label for="services">Servicios, separados por comas</Label>
            <Input id="services" v-model="form.services" maxlength="500" placeholder="Mecánica, neumáticos, aire acondicionado" class="h-11" />
          </div>
          <div class="space-y-2">
            <Label for="brands">Marcas, separadas por comas</Label>
            <Input id="brands" v-model="form.brands" maxlength="500" placeholder="Seat, Volkswagen, Ford" class="h-11" />
          </div>
          <div class="space-y-2">
            <Label for="opening_hours">Horario</Label>
            <Textarea id="opening_hours" v-model="form.opening_hours" rows="3" maxlength="500" placeholder="Lunes a viernes de 9:00 a 18:00" />
          </div>
          <div class="space-y-2">
            <Label for="description">Descripción</Label>
            <Textarea id="description" v-model="form.description" rows="4" maxlength="2000" />
          </div>
          <div class="space-y-2">
            <p class="text-sm font-medium">Dónde está (opcional)</p>
            <p class="text-sm text-muted-foreground">Acerca el mapa y toca encima de tu taller para que salga en el mapa del directorio.</p>
            <WorkshopMap :places="places" editable @pick="pick" />
            <Button v-if="places.length" type="button" variant="outline" size="sm" class="min-h-11" @click="pick(null, null)">Quitar el punto</Button>
          </div>
          <div class="sticky bottom-[4.5rem] z-30 -mx-5 flex items-center gap-3 border-t border-border bg-card px-4 py-3 pr-20 shadow-lg md:static md:mx-0 md:justify-end md:border-0 md:bg-transparent md:p-0 md:pr-0 md:shadow-none">
            <BigButton type="submit" :disabled="form.processing">Guardar</BigButton>
          </div>
          <p v-if="workshop" class="text-center">
            <Link :href="route('workshops.public.show', workshop.id)" class="inline-flex min-h-11 items-center text-[15px] text-link underline">Ver mi ficha</Link>
          </p>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
