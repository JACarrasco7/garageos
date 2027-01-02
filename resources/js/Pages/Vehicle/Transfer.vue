<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { formatDate, formatKm } from '@/lib/format'

const props = defineProps<{
  token: string
  vehicle: { plate: string; brand: string; model: string; year: number; current_km: number }
  from: string
  isOwner: boolean
  includeInvoices: boolean
  showOpenIssues: boolean
  openIssues: { title: string; reported_date: string; km: number }[]
  expiresAt: string
  summary: { entries: number; with_invoice: number; first_date: string | null }
}>()

const form = useForm({})
const error = computed(() => (form.errors as Record<string, string>).transfer)

const accept = () => form.post(route('transfers.accept', props.token))
</script>

<template>
  <Head title="Recibir un coche" />

  <WebLayout>
    <template #header>Recibir un coche</template>

    <div class="mx-auto max-w-xl">
      <PageCard :title="`${vehicle.brand} ${vehicle.model}`">
        <div class="space-y-4 text-sm">
          <p>{{ from }} te pasa este coche con su historial.</p>

          <dl class="grid grid-cols-2 gap-4">
            <div>
              <dt class="text-muted-foreground">Matrícula</dt>
              <dd class="font-medium">{{ vehicle.plate }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Año</dt>
              <dd class="font-medium">{{ vehicle.year }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Kilómetros</dt>
              <dd class="font-medium">{{ formatKm(vehicle.current_km) }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Trabajos apuntados</dt>
              <dd class="font-medium">{{ summary.entries }}, {{ summary.with_invoice }} con factura</dd>
            </div>
          </dl>

          <p class="text-muted-foreground">
            {{ includeInvoices ? 'Las facturas vienen incluidas.' : 'El dueño anterior no entrega las facturas.' }}
            Tienes hasta el {{ formatDate(expiresAt) }}.
          </p>

          <div v-if="showOpenIssues" class="space-y-2">
            <p class="font-medium">Averías abiertas</p>
            <p v-if="!openIssues.length" class="text-muted-foreground">No hay averías abiertas.</p>
            <ul v-else class="divide-y divide-border rounded-lg border border-border">
              <li v-for="(issue, index) in openIssues" :key="index" class="px-3 py-2">
                <p class="font-medium">{{ issue.title }}</p>
                <p class="text-muted-foreground">{{ formatDate(issue.reported_date) }} · {{ formatKm(issue.km) }}</p>
              </li>
            </ul>
          </div>
          <p v-else class="rounded-lg bg-muted p-3 text-muted-foreground">El vendedor no ha indicado si hay averías abiertas.</p>

          <p v-if="isOwner" class="rounded-lg bg-muted p-3">
            Este coche es tuyo. Manda el enlace al comprador: tiene que abrirlo con su cuenta.
          </p>
          <template v-else>
            <p v-if="error" class="text-destructive">{{ error }}</p>
            <Button :disabled="form.processing" @click="accept">
              {{ form.processing ? 'Pasándolo a tu garaje…' : 'Aceptar el coche' }}
            </Button>
          </template>
          <Link v-if="isOwner" :href="route('vehicles.index')" class="text-primary underline">Volver a mis coches</Link>
        </div>
      </PageCard>
    </div>
  </WebLayout>
</template>
