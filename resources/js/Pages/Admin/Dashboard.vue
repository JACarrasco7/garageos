<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'

defineProps<{
  stats: Record<'users' | 'vehicles' | 'maintenance' | 'topics' | 'pending_reports', number>
  pendingWorkshops: { id: number; name: string; address: string | null; city: string | null; phone: string | null; email: string | null }[]
}>()

const verify = (id: number) => router.put(route('workshops.verify', id), { verified: true }, { preserveScroll: true })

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
      <div class="flex flex-wrap gap-3">
        <Button as-child>
          <Link :href="route('community.reports.index')">Revisar denuncias{{ stats.pending_reports ? ` (${stats.pending_reports})` : '' }}</Link>
        </Button>
        <Button as-child variant="outline"><Link :href="route('guides.index')">Guías</Link></Button>
        <Button as-child variant="outline"><Link :href="route('admin.stripe-keys')">Claves de Stripe</Link></Button>
      </div>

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
