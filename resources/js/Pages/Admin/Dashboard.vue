<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'

defineProps<{ stats: Record<'users' | 'vehicles' | 'maintenance' | 'topics' | 'pending_reports', number> }>()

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
    </div>
  </WebLayout>
</template>
