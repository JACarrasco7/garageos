<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import SuspendUserPanel from '@/Components/SuspendUserPanel.vue'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'

defineProps<{
  stats: Record<'users' | 'vehicles' | 'maintenance' | 'topics' | 'pending_reports', number>
  weeklyFunnel: { week: string; start: string; end: string; label: string; events: Record<string, number>; channels: Record<string, number> }[]
  funnelLabels: Record<string, string>
  vehicleChannels: Record<string, string>
  users: { id: number; name: string; email: string; roles: string[]; verified: boolean; created_at: string | null }[]
  queue: {
    pending_count: number
    failed_count: number
    pending: { id: number; name: string; queue: string; attempts: number; available_at: string | null; created_at: string | null }[]
    failed: { id: number; name: string; queue: string; error: string; failed_at: string | null }[]
  }
  backup: { date: string | null; disk: string | null; size_mb: number | null; stale: boolean }
  emailErrors: { mailable: string; error: string; failed_at: string | null }[]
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

const fmtDateTime = (iso: string | null) =>
  iso ? new Date(iso).toLocaleString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—'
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

      <SuspendUserPanel />

      <PageCard title="Cola de trabajos">
        <div class="space-y-4 pt-4 text-sm">
          <div class="flex flex-wrap gap-4">
            <p><span class="text-muted-foreground">Pendientes:</span> <strong class="tabular-nums">{{ queue.pending_count }}</strong></p>
            <p>
              <span class="text-muted-foreground">Fallidos:</span>
              <strong class="tabular-nums" :class="queue.failed_count ? 'text-destructive' : ''">{{ queue.failed_count }}</strong>
            </p>
          </div>

          <div v-if="queue.failed.length">
            <h3 class="mb-2 font-medium">Últimos fallidos</h3>
            <ul class="divide-y divide-border">
              <li v-for="job in queue.failed" :key="job.id" class="space-y-1 py-2">
                <p class="break-all font-medium">{{ job.name }}</p>
                <p class="text-xs text-muted-foreground">
                  Cola {{ job.queue }} · {{ fmtDateTime(job.failed_at) }} · {{ job.error }}
                </p>
              </li>
            </ul>
          </div>

          <div v-if="queue.pending.length">
            <h3 class="mb-2 font-medium">Pendientes</h3>
            <ul class="divide-y divide-border">
              <li v-for="job in queue.pending" :key="job.id" class="flex flex-wrap justify-between gap-2 py-2">
                <span class="break-all">{{ job.name }}</span>
                <span class="text-xs text-muted-foreground">
                  Cola {{ job.queue }} · {{ job.attempts }} intentos · {{ fmtDateTime(job.created_at) }}
                </span>
              </li>
            </ul>
          </div>

          <p v-if="!queue.pending.length && !queue.failed.length" class="text-muted-foreground">No hay trabajos en la cola.</p>
          <p class="text-xs text-muted-foreground">No se enseña el contenido de los trabajos porque puede llevar datos privados.</p>
        </div>
      </PageCard>

      <PageCard title="Última copia y errores de correo">
        <div class="space-y-4 pt-4 text-sm">
          <div>
            <h3 class="mb-1 font-medium">Última copia</h3>
            <p v-if="backup.date">
              {{ fmtDateTime(backup.date) }} · disco {{ backup.disk }} · {{ backup.size_mb }} MB
              <span v-if="backup.stale" class="block text-destructive">Hace más de 2 días de la última copia: revisa el programador.</span>
            </p>
            <p v-else class="text-muted-foreground">No hay copias disponibles en los discos configurados.</p>
          </div>

          <div>
            <h3 class="mb-1 font-medium">Últimos errores de correo</h3>
            <ul v-if="emailErrors.length" class="divide-y divide-border">
              <li v-for="(error, index) in emailErrors" :key="index" class="space-y-1 py-2">
                <p class="break-all font-medium">{{ error.mailable }}</p>
                <p class="text-xs text-muted-foreground">{{ fmtDateTime(error.failed_at) }} · {{ error.error }}</p>
              </li>
            </ul>
            <p v-else class="text-muted-foreground">No hay errores de correo registrados.</p>
          </div>
        </div>
      </PageCard>

      <PageCard title="Últimos usuarios">
        <div class="overflow-x-auto pt-4">
          <table class="w-full min-w-[32rem] text-left text-sm">
            <thead>
              <tr class="border-b border-border text-muted-foreground">
                <th class="py-2 pr-3 font-medium">Nombre</th>
                <th class="py-2 pr-3 font-medium">Correo</th>
                <th class="py-2 pr-3 font-medium">Alta</th>
                <th class="py-2 font-medium">Estado</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in users" :key="user.id" class="border-b border-border">
                <td class="py-2 pr-3">{{ user.name }}</td>
                <td class="break-all py-2 pr-3">{{ user.email }}</td>
                <td class="py-2 pr-3 tabular-nums">{{ user.created_at ? formatDate(user.created_at) : '—' }}</td>
                <td class="py-2">
                  <span v-if="!user.verified" class="text-muted-foreground">Sin verificar</span>
                  <span v-else-if="user.roles.length">{{ user.roles.join(', ') }}</span>
                  <span v-else class="text-muted-foreground">Usuario</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </PageCard>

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
