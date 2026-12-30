<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'

defineProps<{
  stats: Record<'users' | 'vehicles' | 'maintenance' | 'topics' | 'pending_reports', number>
  weeklyFunnel: { week: string; start: string; end: string; label: string; events: Record<string, number>; channels: Record<string, number> }[]
  funnelLabels: Record<string, string>
  vehicleChannels: Record<string, string>
  pendingWorkshops: { id: number; name: string; address: string | null; city: string | null; phone: string | null; email: string | null }[]
  pendingClaims: {
    id: number
    workshop: { id: number; name: string; city: string | null }
    claimant: { name: string; email: string }
    message: string
    phone: string
    email: string | null
    date: string
  }[]
}>()

const verify = (id: number) => router.put(route('workshops.verify', id), { verified: true }, { preserveScroll: true })
const approveClaim = (id: number) => router.put(route('admin.claims.approve', id), {}, { preserveScroll: true })
const rejectClaim = (id: number) => router.put(route('admin.claims.reject', id), {}, { preserveScroll: true })
const pageErrors = computed(() => usePage().props.errors as Record<string, string>)

const labels = { users: 'Usuarios', vehicles: 'Coches', maintenance: 'Mantenimientos', topics: 'Temas', pending_reports: 'Denuncias' } as const
</script>

<template>
  <Head title="Administración" />

  <WebLayout>
    <template #header>Administración</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <PageCard>
        <dl class="grid grid-cols-2 gap-4 pt-5 sm:grid-cols-5">
          <div v-for="(label, key) in labels" :key="key">
            <dt class="text-sm text-muted-foreground">{{ label }}</dt>
            <dd class="text-2xl font-semibold tabular-nums">{{ stats[key].toLocaleString('es-ES') }}</dd>
          </div>
        </dl>
      </PageCard>

      <PageCard title="Embudo de las últimas 8 semanas">
        <div class="overflow-x-auto pt-4">
          <table class="w-full min-w-[52rem] text-left text-sm">
            <thead>
              <tr class="border-b border-border text-muted-foreground">
                <th class="py-2 pr-3 font-medium">Semana</th>
                <th v-for="(label, event) in funnelLabels" :key="event" class="py-2 pr-3 text-right font-medium">{{ label }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="week in weeklyFunnel" :key="week.week" class="border-b border-border align-top">
                <td class="py-2 pr-3 font-medium">{{ week.label }}</td>
                <td v-for="(label, event) in funnelLabels" :key="event" class="py-2 pr-3 text-right tabular-nums">
                  {{ week.events[event] ?? 0 }}
                  <span v-if="event === 'first_vehicle' && Object.keys(week.channels).length" class="block text-xs text-muted-foreground">
                    {{ Object.entries(week.channels).map(([channel, total]) => `${vehicleChannels[channel] ?? channel}: ${total}`).join(' · ') }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="pt-3 text-sm text-muted-foreground">
          Medición propia sin cookies: un contador por día y evento, sin IP, sin usuario y sin contenido. No cuentan los robots ni los administradores.
        </p>
      </PageCard>
      <div class="flex flex-wrap gap-3">
        <Button as-child>
          <Link :href="route('community.reports.index')">Revisar denuncias{{ stats.pending_reports ? ` (${stats.pending_reports})` : '' }}</Link>
        </Button>
        <Button as-child variant="outline"><Link :href="route('guides.index')">Guías</Link></Button>
        <Button as-child variant="outline"><Link :href="route('admin.stripe-keys')">Claves de Stripe</Link></Button>
      </div>

      <PageCard v-if="pendingClaims.length" title="Fichas reclamadas">
        <p class="mb-2 text-sm text-muted-foreground">
          Comprueba que quien la reclama es el dueño del negocio. Al aprobarla, pasa a gestionar la ficha.
        </p>
        <p v-if="pageErrors.claim" class="mb-2 text-sm text-destructive">{{ pageErrors.claim }}</p>
        <ul class="divide-y divide-border">
          <li v-for="claim in pendingClaims" :key="claim.id" class="space-y-2 py-4 text-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div class="space-y-1">
                <p>
                  <Link :href="route('workshops.public.show', claim.workshop.id)" class="font-medium underline">
                    {{ claim.workshop.name }}
                  </Link>
                  <span class="text-muted-foreground">· {{ claim.workshop.city }}</span>
                </p>
                <p class="text-muted-foreground">
                  Pide la ficha <strong class="text-foreground">{{ claim.claimant.name }}</strong> ({{ claim.claimant.email }}) el
                  {{ formatDate(claim.date) }}
                </p>
              </div>
              <div class="flex flex-wrap gap-2">
                <Button size="sm" @click="approveClaim(claim.id)">Aprobar</Button>
                <Button size="sm" variant="outline" @click="rejectClaim(claim.id)">Rechazar</Button>
              </div>
            </div>
            <p class="whitespace-pre-line break-words">{{ claim.message }}</p>
            <p class="text-muted-foreground">
              Contacto del negocio: {{ [claim.phone, claim.email].filter(Boolean).join(' · ') }}
            </p>
          </li>
        </ul>
      </PageCard>

      <PageCard v-if="pendingWorkshops.length" title="Talleres por comprobar">
        <p class="mb-2 text-sm text-muted-foreground">Llama antes de publicarlos: podrán confirmar trabajos en los historiales.</p>
        <ul class="divide-y divide-border">
          <li v-for="workshop in pendingWorkshops" :key="workshop.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
            <div>
              <Link :href="route('workshops.public.show', workshop.id)" class="font-medium underline">{{ workshop.name }}</Link>
              <p class="text-muted-foreground">{{ [workshop.address, workshop.city, workshop.phone, workshop.email].filter(Boolean).join(' · ') }}</p>
            </div>
            <Button size="sm" @click="verify(workshop.id)">Publicar</Button>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
