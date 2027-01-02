<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { CloudOff } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { useOfflineQueue } from '@/Composables/useOfflineQueue'
import { expenseCategories } from '@/lib/expenses'
import { maintenanceTitles, maintenanceTypes } from '@/lib/maintenance'
import { euros } from '@/lib/format'
import { browserIsOffline, type OfflineItem, type OfflineKind, type OfflineStatus, type OfflineVehicle } from '@/lib/offlineQueue'

const page = usePage()
const { state, init, sync, discard, confirmKm, correct, reset } = useOfflineQueue()

const open = ref(false)
const editingId = ref<string | null>(null)
const draft = reactive<Record<string, string>>({})

const userId = computed(() => (page.props.auth as { user?: { id?: number } | null } | undefined)?.user?.id ?? null)
const vehicles = computed(() => (page.props.offlineVehicles as OfflineVehicle[] | undefined) ?? [])

const syncIfPossible = () => {
  if (userId.value !== null && !browserIsOffline()) void sync()
}

watch(
  [userId, vehicles],
  ([id, list]) => {
    if (id === null) {
      reset()
      return
    }
    init(id, list)
    syncIfPossible()
  },
  { immediate: true, deep: true },
)

const onOnline = () => syncIfPossible()

onMounted(() => window.addEventListener('online', onOnline))
onBeforeUnmount(() => window.removeEventListener('online', onOnline))

watch(
  () => state.items.length,
  (count) => {
    if (count === 0) open.value = false
  },
)

const kindLabels: Record<OfflineKind, string> = { km: 'Kilómetros', expense: 'Gasto', maintenance: 'Trabajo' }
const statusLabels: Record<OfflineStatus, string> = {
  pending: 'Pendiente',
  needs_confirmation: 'Revisar km',
  rejected: 'Rechazado',
}
const statusClasses: Record<OfflineStatus, string> = {
  pending: 'bg-secondary text-secondary-foreground',
  needs_confirmation: 'bg-primary/10 text-primary',
  rejected: 'bg-destructive/10 text-destructive',
}

const expenseOptions = Object.keys(expenseCategories).filter((key) => key !== 'mantenimiento')
const maintenanceOptions = Object.keys(maintenanceTypes)

const summaryOf = (item: OfflineItem): string => {
  const payload = item.payload

  if (item.kind === 'km') {
    return `${payload.km} km · ${payload.recorded_at}`
  }

  if (item.kind === 'expense') {
    const category = expenseCategories[String(payload.category)] ?? String(payload.category)
    const km = payload.km ? ` · ${payload.km} km` : ''
    const notes = payload.notes ? ` · ${payload.notes}` : ''
    return `${category} · ${euros(Number(payload.amount))} · ${payload.spent_at}${km}${notes}`
  }

  const type = maintenanceTypes[String(payload.type)] ?? String(payload.type)
  const cost = payload.cost !== null && payload.cost !== undefined && payload.cost !== '' ? ` · ${euros(Number(payload.cost))}` : ''
  const notes = payload.notes ? ` · ${payload.notes}` : ''
  return `${type} · ${payload.service_date} · ${payload.km_at_service} km${cost}${notes}`
}

const startEdit = (item: OfflineItem) => {
  editingId.value = item.id
  Object.keys(draft).forEach((key) => delete draft[key])

  const payload = item.payload

  if (item.kind === 'km') {
    draft.km = String(payload.km ?? '')
    draft.recorded_at = String(payload.recorded_at ?? '')
  } else if (item.kind === 'expense') {
    draft.category = String(payload.category ?? 'otro')
    draft.amount = String(payload.amount ?? '')
    draft.spent_at = String(payload.spent_at ?? '')
    draft.km = payload.km === null || payload.km === undefined ? '' : String(payload.km)
    draft.notes = String(payload.notes ?? '')
  } else {
    draft.type = String(payload.type ?? 'otro')
    draft.service_date = String(payload.service_date ?? '')
    draft.km_at_service = String(payload.km_at_service ?? '')
    draft.cost = payload.cost === null || payload.cost === undefined ? '' : String(payload.cost)
    draft.notes = String(payload.notes ?? '')
  }
}

const saveEdit = async (item: OfflineItem) => {
  const payload = item.payload
  let next: Record<string, unknown>

  if (item.kind === 'km') {
    next = { ...payload, km: draft.km, recorded_at: draft.recorded_at }
  } else if (item.kind === 'expense') {
    next = {
      ...payload,
      category: draft.category,
      amount: draft.amount,
      spent_at: draft.spent_at,
      km: draft.km === '' ? null : draft.km,
      notes: draft.notes,
    }
  } else {
    next = {
      ...payload,
      type: draft.type,
      title: maintenanceTitles[draft.type] ?? maintenanceTypes[draft.type] ?? payload.title,
      service_date: draft.service_date,
      km_at_service: draft.km_at_service,
      cost: draft.cost === '' ? null : draft.cost,
      notes: draft.notes,
    }
  }

  editingId.value = null
  await correct(item.id, next)
}

const discardItem = (id: string) => {
  if (editingId.value === id) editingId.value = null
  discard(id)
}
</script>

<template>
  <div v-if="state.items.length" class="fixed bottom-20 left-4 z-40 md:bottom-4">
    <Button type="button" variant="outline" class="min-h-11 shadow-lg" @click="open = true">
      <CloudOff class="h-4 w-4" />
      {{ state.items.length === 1 ? '1 apunte sin enviar' : `${state.items.length} apuntes sin enviar` }}
    </Button>
  </div>

  <Dialog :open="open" @update:open="(value) => (open = value)">
    <DialogContent class="max-h-[85vh] overflow-y-auto sm:max-w-lg">
      <DialogHeader>
        <DialogTitle>Apuntes sin enviar</DialogTitle>
        <DialogDescription>
          Se envían solos al volver la conexión. Revisa los que necesitan tu atención o descártalos.
        </DialogDescription>
      </DialogHeader>

      <p v-if="state.authRequired" class="rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive" role="alert">
        Tu sesión ha caducado. Vuelve a entrar para enviar los apuntes pendientes.
      </p>

      <ul class="space-y-3">
        <li v-for="item in state.items" :key="item.id" class="rounded-lg border border-border p-3 text-sm">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 space-y-1">
              <p class="font-medium text-foreground">{{ kindLabels[item.kind] }} · {{ item.vehicleLabel }}</p>
              <p class="break-words text-muted-foreground">{{ summaryOf(item) }}</p>
            </div>
            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium" :class="statusClasses[item.status]">
              {{ statusLabels[item.status] }}
            </span>
          </div>

          <p v-if="item.error" class="mt-2 text-destructive" role="alert">{{ item.error }}</p>
          <p v-else-if="item.status === 'pending'" class="mt-2 text-muted-foreground">
            {{ state.syncing ? 'Enviando…' : 'Se enviará al volver la conexión.' }}
          </p>

          <div class="mt-3 flex flex-wrap gap-2">
            <Button v-if="item.status === 'needs_confirmation'" type="button" size="sm" :disabled="state.syncing" @click="confirmKm(item.id)">
              Sí, guardar
            </Button>
            <Button v-if="item.status === 'rejected'" type="button" size="sm" variant="outline" @click="startEdit(item)">
              Corregir
            </Button>
            <Button type="button" size="sm" variant="ghost" @click="discardItem(item.id)">Descartar</Button>
          </div>

          <form v-if="editingId === item.id" class="mt-3 space-y-3 border-t border-border pt-3" @submit.prevent="saveEdit(item)">
            <div v-if="item.kind === 'km'" class="grid grid-cols-2 gap-3">
              <div class="space-y-1">
                <Label :for="`km-${item.id}`">Kilómetros</Label>
                <Input :id="`km-${item.id}`" v-model="draft.km" type="number" inputmode="numeric" min="1" required />
              </div>
              <div class="space-y-1">
                <Label :for="`date-${item.id}`">Fecha</Label>
                <Input :id="`date-${item.id}`" v-model="draft.recorded_at" type="date" required />
              </div>
            </div>

            <template v-else-if="item.kind === 'expense'">
              <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                  <Label :for="`category-${item.id}`">Tipo</Label>
                  <select :id="`category-${item.id}`" v-model="draft.category" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                    <option v-for="category in expenseOptions" :key="category" :value="category">
                      {{ expenseCategories[category] ?? category }}
                    </option>
                  </select>
                </div>
                <div class="space-y-1">
                  <Label :for="`amount-${item.id}`">Importe (€)</Label>
                  <Input :id="`amount-${item.id}`" v-model="draft.amount" type="number" inputmode="decimal" step="0.01" min="0.01" required />
                </div>
                <div class="space-y-1">
                  <Label :for="`date-${item.id}`">Fecha</Label>
                  <Input :id="`date-${item.id}`" v-model="draft.spent_at" type="date" required />
                </div>
                <div class="space-y-1">
                  <Label :for="`km-${item.id}`">Kilómetros</Label>
                  <Input :id="`km-${item.id}`" v-model="draft.km" type="number" inputmode="numeric" min="1" />
                </div>
              </div>
              <div class="space-y-1">
                <Label :for="`notes-${item.id}`">Nota</Label>
                <Input :id="`notes-${item.id}`" v-model="draft.notes" maxlength="255" />
              </div>
            </template>

            <template v-else>
              <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                  <Label :for="`type-${item.id}`">Tipo</Label>
                  <select :id="`type-${item.id}`" v-model="draft.type" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                    <option v-for="type in maintenanceOptions" :key="type" :value="type">
                      {{ maintenanceTypes[type] ?? type }}
                    </option>
                  </select>
                </div>
                <div class="space-y-1">
                  <Label :for="`date-${item.id}`">Fecha</Label>
                  <Input :id="`date-${item.id}`" v-model="draft.service_date" type="date" required />
                </div>
                <div class="space-y-1">
                  <Label :for="`km-${item.id}`">Kilómetros</Label>
                  <Input :id="`km-${item.id}`" v-model="draft.km_at_service" type="number" inputmode="numeric" min="0" required />
                </div>
                <div class="space-y-1">
                  <Label :for="`cost-${item.id}`">Coste (€)</Label>
                  <Input :id="`cost-${item.id}`" v-model="draft.cost" type="number" inputmode="decimal" step="0.01" min="0" />
                </div>
              </div>
              <div class="space-y-1">
                <Label :for="`notes-${item.id}`">Notas</Label>
                <Textarea :id="`notes-${item.id}`" v-model="draft.notes" rows="2" />
              </div>
            </template>

            <div class="flex flex-wrap gap-2">
              <Button type="submit" size="sm" :disabled="state.syncing">Guardar y reintentar</Button>
              <Button type="button" size="sm" variant="ghost" @click="editingId = null">Cancelar</Button>
            </div>
          </form>
        </li>
      </ul>

      <DialogFooter>
        <Button type="button" variant="outline" @click="open = false">Cerrar</Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
