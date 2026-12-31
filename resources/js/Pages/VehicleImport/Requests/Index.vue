<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import { Head } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'

interface ImportRequest {
  id: number
  brand: string
  model: string
  year?: number
  budget_min?: number
  budget_max?: number
  status: string
  offers_count?: number
}

defineProps<{
  requests: {
    data: ImportRequest[]
  }
}>()
</script>

<template>
  <Head title="Mis Solicitudes de Importación" />

  <WebLayout>
    <template #header>
      Mis Solicitudes de Importación
    </template>

    <div class="container mx-auto py-6">
      <div class="mb-6 flex justify-end">
        <Button as-child>
          <Link :href="route('vehicle-import.requests.create')">Nueva Solicitud</Link>
        </Button>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Solicitudes</CardTitle>
        </CardHeader>
        <CardContent>
          <p v-if="!requests.data.length" class="text-sm text-muted-foreground">Todavía no has hecho ninguna solicitud.</p>
          <ul v-else class="divide-y divide-border">
            <li
              v-for="request in requests.data"
              :key="request.id"
              class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
            >
              <div class="min-w-0 space-y-1">
                <div class="font-medium">
                  {{ request.brand }} {{ request.model }}
                  <span v-if="request.year" class="font-normal text-muted-foreground">({{ request.year }})</span>
                </div>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                  <span v-if="request.budget_min && request.budget_max">
                    {{ request.budget_min }}€ - {{ request.budget_max }}€
                  </span>
                  <span v-else>Sin rango</span>
                  <span>{{ request.offers_count || 0 }} {{ (request.offers_count || 0) === 1 ? 'oferta' : 'ofertas' }}</span>
                </div>
              </div>
              <div class="flex shrink-0 items-center gap-2">
                <Badge :variant="request.status === 'open' ? 'default' : 'secondary'">
                  {{ request.status === 'open' ? 'Abierta' : 'Cerrada' }}
                </Badge>
                <Button variant="outline" size="sm" class="min-h-11" as-child>
                  <Link :href="route('vehicle-import.requests.show', request.id)">Ver</Link>
                </Button>
              </div>
            </li>
          </ul>
        </CardContent>
      </Card>
    </div>
  </WebLayout>
</template>
