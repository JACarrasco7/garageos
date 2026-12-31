<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import EmptyState from '@/Components/EmptyState.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { euros, formatDate } from '@/lib/format'
import { maintenanceTypes } from '@/lib/maintenance'

defineProps<{
  quotes: {
    data: {
      id: number
      work_type: string
      message: string
      status: 'pending' | 'answered'
      amount: number | null
      response_note: string | null
      date: string
      answered_date: string | null
      vehicle: { brand: string; model: string; year: number | null }
      workshop: { id: number; name: string; city: string | null; is_verified: boolean }
    }[]
    links: { url: string | null; label: string; active: boolean }[]
  }
}>()
</script>

<template>
  <Head title="Presupuestos" />

  <WebLayout>
    <template #header>Presupuestos</template>

    <div class="mx-auto max-w-3xl space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted-foreground">Lo que has pedido a los talleres y lo que te han contestado.</p>
        <Button as-child><Link :href="route('quotes.create')">Pedir presupuesto</Link></Button>
      </div>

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
              <Badge :variant="quote.status === 'answered' ? 'default' : 'secondary'">
                {{ quote.status === 'answered' ? 'Respondido' : 'Esperando respuesta' }}
              </Badge>
            </div>
            <p class="whitespace-pre-line break-words text-sm">{{ quote.message }}</p>
            <div v-if="quote.status === 'answered' && quote.amount !== null" class="space-y-1 rounded-lg bg-muted p-3 text-sm">
              <p class="font-medium text-foreground">
                {{ euros(quote.amount) }}
                <span v-if="quote.answered_date" class="font-normal text-muted-foreground"> · {{ formatDate(quote.answered_date) }}</span>
              </p>
              <p v-if="quote.response_note" class="whitespace-pre-line break-words">{{ quote.response_note }}</p>
            </div>
          </li>
        </ul>

        <nav v-if="quotes.links.length > 3" class="mt-6 flex flex-wrap gap-2" aria-label="Páginas">
          <template v-for="(link, index) in quotes.links" :key="index">
            <Link
              v-if="link.url"
              :href="link.url"
              preserve-scroll
              class="rounded-md border px-3 py-1 text-sm"
              :class="link.active ? 'bg-primary text-primary-foreground' : 'text-foreground'"
              v-html="link.label"
            />
          </template>
        </nav>
      </PageCard>
    </div>
  </WebLayout>
</template>
