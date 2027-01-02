<script setup lang="ts">
import { computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import KmChart from '@/Components/KmChart.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { formatDate, formatKm, today } from '@/lib/format'
import { newIdempotencyKey } from '@/lib/idempotency'
import { browserIsOffline } from '@/lib/offlineQueue'
import { useConfirm } from '@/Composables/useConfirm'
import { useKmConfirmation } from '@/Composables/useKmConfirmation'
import { useOfflineQueue } from '@/Composables/useOfflineQueue'

const props = defineProps<{
  vehicleId: number
  timeline: {
    readings: { id: number | null; date: string; km: number; source: string; label: string; consistent: boolean; created_by_name?: string | null }[]
    consistent: boolean
    per_year: number | null
  }
}>()

const form = useForm({
  km: '' as string | number,
  recorded_at: today(),
  confirmar_km: false,
  _idempotency_key: newIdempotencyKey(),
})

const newestFirst = computed(() => [...props.timeline.readings].reverse())

const { confirm } = useConfirm()
const { confirmKmJump } = useKmConfirmation()
const { saveOffline } = useOfflineQueue()

const onSuccess = () => {
  form.reset('km')
  form.recorded_at = today()
  form.confirmar_km = false
  form._idempotency_key = newIdempotencyKey()
}

const queueOffline = () =>
  saveOffline('km', props.vehicleId, {
    km: Number(form.km),
    recorded_at: form.recorded_at,
  })

const postKm = (options: Record<string, unknown> = {}) =>
  form.post(route('vehicles.km.store', props.vehicleId), {
    preserveScroll: true,
    preserveState: true,
    onSuccess,
    ...options,
  })

const save = () => {
  if (browserIsOffline()) {
    if (queueOffline()) onSuccess()
    return
  }

  form.confirmar_km = false
  postKm({
    onNetworkError: () => {
      if (queueOffline()) onSuccess()
    },
    onError: async (errors) => {
      if (await confirmKmJump(errors.km, () => form.clearErrors('km'))) {
        form.confirmar_km = true
        postKm()
      }
    },
  })
}

const remove = async (id: number) => {
  const confirmed = await confirm({
    title: 'Borrar lectura',
    message: '¿Borrar esta lectura?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('vehicles.km.destroy', id), { preserveScroll: true, preserveState: true })
}
</script>

<template>
  <div class="space-y-5">
    <form class="flex flex-wrap items-end gap-3" @submit.prevent="save">
      <div class="min-w-36 flex-1 space-y-1">
        <Label for="km">Kilómetros</Label>
        <Input id="km" v-model="form.km" type="number" inputmode="numeric" min="1" required />
      </div>
      <div class="min-w-36 flex-1 space-y-1">
        <Label for="recorded_at">Fecha</Label>
        <Input id="recorded_at" v-model="form.recorded_at" type="date" :max="today()" required />
      </div>
      <Button type="submit" :disabled="form.processing">Guardar</Button>
    </form>
    <p v-if="form.errors.km || form.errors.recorded_at" class="text-sm text-destructive">
      {{ form.errors.km || form.errors.recorded_at }}
    </p>

    <p v-if="!timeline.consistent" class="rounded-lg border border-destructive/40 p-3 text-sm text-foreground">
      Hay lecturas que no cuadran con las demás. Corrígelas o bórralas: un comprador también lo verá.
    </p>

    <KmChart :readings="timeline.readings" />
    <p v-if="timeline.per_year !== null" class="text-sm text-muted-foreground">
      Media: {{ formatKm(timeline.per_year) }} al año.
    </p>

    <ul class="divide-y divide-border">
      <li v-for="(reading, index) in newestFirst" :key="index" class="flex items-center justify-between gap-3 py-3 text-sm">
        <div class="min-w-0">
          <p class="font-medium" :class="reading.consistent ? 'text-foreground' : 'text-destructive'">
            {{ formatKm(reading.km) }}
            <span v-if="!reading.consistent" class="font-normal">· no cuadra</span>
          </p>
          <p class="truncate text-muted-foreground">
            {{ formatDate(reading.date) }} · {{ reading.label }}
            <template v-if="reading.created_by_name"> · Apuntado por {{ reading.created_by_name }}</template>
          </p>
        </div>
        <Button v-if="reading.id" type="button" size="sm" variant="ghost" @click="remove(reading.id)">Borrar</Button>
      </li>
    </ul>
  </div>
</template>
