<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import EmptyState from '@/Components/EmptyState.vue'
import PaginationNav from '@/Components/PaginationNav.vue'
import { useConfirm } from '@/Composables/useConfirm'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { euros, formatDate } from '@/lib/format'
import { maintenanceTypes } from '@/lib/maintenance'
import { clientQuoteStatusLabel, quoteStatusVariant, type QuoteStatus } from '@/lib/quotes'

type Quote = {
  id: number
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
  vehicle_id: number | null
  maintenance_entry_id: number | null
  can_log: boolean
  vehicle: { brand: string; model: string; year: number | null }
  workshop: { id: number; name: string; city: string | null; is_verified: boolean }
}

defineProps<{
  quotes: {
    data: Quote[]
    links: { url: string | null; label: string; active: boolean }[]
  }
}>()

const page = usePage()
const { confirm } = useConfirm()
const busy = ref<number | null>(null)
const quoteError = computed(() => (page.props.errors as Record<string, string>).quote)

const act = (id: number, action: 'cancel' | 'accept' | 'reject') =>
  router.put(route(`quotes.${action}`, id), {}, {
    preserveScroll: true,
    onStart: () => (busy.value = id),
    onFinish: () => (busy.value = null),
  })

const cancelQuote = async (quote: Quote) => {
  const ok = await confirm({
    title: '¿Anular el presupuesto?',
    message: 'El taller dejará de verlo y ya no podrá responderte.',
    confirmLabel: 'Anular',
    destructive: true,
  })
  if (ok) act(quote.id, 'cancel')
}

const acceptQuote = async (quote: Quote) => {
  const ok = await confirm({
    title: '¿Aceptar el presupuesto?',
    message: 'Quedará aceptado y podrás apuntarlo en el historial de tu coche.',
    confirmLabel: 'Aceptar',
  })
  if (ok) act(quote.id, 'accept')
}

const rejectQuote = async (quote: Quote) => {
  const ok = await confirm({
    title: '¿Rechazar el presupuesto?',
    message: 'El taller verá que no aceptas su oferta.',
    confirmLabel: 'Rechazar',
    destructive: true,
  })
  if (ok) act(quote.id, 'reject')
}
</script>

<template>
  <Head title="Presupuestos" />

  <WebLayout>
    <template #header>Presupuestos</template>

    <div class="mx-auto max-w-3xl space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted-foreground">Lo que has pedido a los talleres y lo que te han contestado.</p>
        <Button as-child class="min-h-11"><Link :href="route('quotes.create')">Pedir presupuesto</Link></Button>
      </div>

      <p v-if="quoteError" class="text-sm text-destructive" role="alert">{{ quoteError }}</p>

      <PageCard title="Tus presupuestos">
        <EmptyState
          v-if="!quotes.data.length"
          compact
          title="Todavía no has pedido ningún presupuesto"
          description="Cuando pidas uno a un taller, lo verás aquí."
        />
        <ul v-else class="divide-y divide-border">
          <li v-for="quote in quotes.data" :key="quote.id" class="space-y-3 py-4 first:pt-0 last:pb-0">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="space-y-1">
                <p class="font-medium text-foreground">
                  <Link
                    v-if="quote.workshop.is_verified"
                    :href="route('workshops.public.show', quote.workshop.id)"
                    class="text-primary underline"
                  >{{ quote.workshop.name }}</Link>
                  <span v-else>{{ quote.workshop.name }}</span>
                  <span v-if="quote.workshop.city" class="font-normal text-muted-foreground"> · {{ quote.workshop.city }}</span>
                </p>
                <p class="text-sm text-muted-foreground">
                  {{ quote.vehicle.brand }} {{ quote.vehicle.model }}<template v-if="quote.vehicle.year"> ({{ quote.vehicle.year }})</template>
                  · {{ maintenanceTypes[quote.work_type] ?? quote.work_type }} · {{ formatDate(quote.date) }}
                </p>
              </div>
              <Badge :variant="quoteStatusVariant(quote.status, quote.is_expired)">
                {{ clientQuoteStatusLabel(quote.status, quote.is_expired) }}
              </Badge>
            </div>
            <p class="whitespace-pre-line break-words text-sm">{{ quote.message }}</p>

            <div v-if="quote.status === 'answered' && quote.amount !== null" class="space-y-1 rounded-lg bg-muted p-3 text-sm">
              <p class="font-medium text-foreground">
                {{ euros(quote.amount) }}
                <span v-if="quote.answered_date" class="font-normal text-muted-foreground"> · {{ formatDate(quote.answered_date) }}</span>
              </p>
              <p v-if="quote.response_note" class="whitespace-pre-line break-words">{{ quote.response_note }}</p>
              <p v-if="quote.valid_until" class="text-muted-foreground">
                Válido hasta el {{ formatDate(quote.valid_until) }}.
              </p>
              <p v-if="quote.is_expired" class="text-destructive">
                Este presupuesto ha caducado y ya no se puede aceptar.
              </p>
            </div>

            <div v-if="quote.status === 'declined'" class="space-y-1 rounded-lg bg-muted p-3 text-sm">
              <p class="text-foreground">{{ quote.workshop.name }} no puede hacer este trabajo.</p>
              <p v-if="quote.decline_reason" class="whitespace-pre-line break-words">{{ quote.decline_reason }}</p>
            </div>

            <p v-else-if="quote.status === 'cancelled'" class="text-sm text-muted-foreground">
              Anulaste esta petición de presupuesto.
            </p>

            <p v-else-if="quote.status === 'rejected'" class="text-sm text-muted-foreground">
              Has rechazado este presupuesto.
            </p>

            <div v-if="quote.status === 'accepted'" class="space-y-2">
              <p class="text-sm text-muted-foreground">
                Has aceptado el presupuesto. Apúntalo en el historial de tu coche para que quede guardado.
              </p>
              <Button v-if="quote.can_log && quote.vehicle_id !== null" as-child class="min-h-11">
                <Link :href="route('maintenance.create', { vehicle: quote.vehicle_id, quote: quote.id })">
                  Apuntar en el historial
                </Link>
              </Button>
              <p v-else class="text-sm text-muted-foreground">
                El coche ya no está en tu garaje, así que no se puede apuntar en el historial.
              </p>
            </div>

            <div v-else-if="quote.status === 'done'" class="space-y-1">
              <p class="text-sm text-muted-foreground">Apuntado en el historial de tu coche.</p>
              <p v-if="quote.vehicle_id !== null">
                <Link
                  :href="route('maintenance.vehicle.index', quote.vehicle_id)"
                  class="inline-flex min-h-11 items-center text-sm text-primary underline"
                >Ver el historial</Link>
              </p>
            </div>

            <div v-if="quote.status === 'pending'" class="flex flex-wrap gap-2">
              <Button
                variant="outline"
                class="min-h-11"
                :disabled="busy === quote.id"
                @click="cancelQuote(quote)"
              >Anular petición</Button>
            </div>

            <div v-else-if="quote.status === 'answered' && !quote.is_expired" class="flex flex-wrap gap-2">
              <Button class="min-h-11" :disabled="busy === quote.id" @click="acceptQuote(quote)">Aceptar presupuesto</Button>
              <Button variant="outline" class="min-h-11" :disabled="busy === quote.id" @click="rejectQuote(quote)">Rechazar</Button>
            </div>
          </li>
        </ul>

        <PaginationNav :links="quotes.links" />
      </PageCard>
    </div>
  </WebLayout>
</template>
