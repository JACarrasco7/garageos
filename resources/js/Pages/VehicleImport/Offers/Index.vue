<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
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
  user: {
    workshop?: { city?: string }
  }
}

defineProps<{
  requests: {
    data: ImportRequest[]
  }
}>()
</script>

<template>
  <Head title="Solicitudes Abiertas" />

  <WebLayout>
    <template #header>
      Solicitudes Abiertas para Ofertar
    </template>

    <div class="container mx-auto py-6">
      <Card>
        <CardHeader>
          <CardTitle>Solicitudes Disponibles</CardTitle>
        </CardHeader>
        <CardContent>
          <p v-if="!requests.data.length" class="text-sm text-muted-foreground">No hay solicitudes abiertas ahora mismo.</p>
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
                  <span>{{ request.user.workshop?.city || 'Sin ubicación' }}</span>
                </div>
              </div>
              <Button variant="outline" size="sm" class="min-h-11 shrink-0" as-child>
                <Link :href="route('vehicle-import.requests.show', request.id)">Ver detalles</Link>
              </Button>
            </li>
          </ul>
        </CardContent>
      </Card>
    </div>
  </WebLayout>
</template>
