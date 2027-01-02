<script setup lang="ts">
import { computed, nextTick } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Plus, Trash2 } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import WebLayout from '@/layouts/WebLayout.vue'
import { useKmConfirmation } from '@/Composables/useKmConfirmation'
import { today } from '@/lib/format'
import { maintenanceTitles, maintenanceTypes } from '@/lib/maintenance'

const props = defineProps<{ vehicle: { id: number; brand: string; model: string; current_km: number } }>()

const MAX_ROWS = 50
const emptyRow = (type = 'aceite') => ({ type, title: '', service_date: '', km_at_service: '' as string | number, cost: '' as string | number })
type Row = ReturnType<typeof emptyRow>

const form = useForm({ entries: [emptyRow('aceite'), emptyRow('neumaticos'), emptyRow('frenos')] as Row[], confirmar_km: false })
const { confirmKmJump } = useKmConfirmation()

const isFilled = (row: Row) => !!(row.title || row.service_date || row.km_at_service !== '' || row.cost !== '')
const filled = computed(() => form.entries.filter(isFilled).length)
const error = (index: number, field: string) => (form.errors as Record<string, string>)[`entries.${index}.${field}`]

const add = async () => {
  form.entries.push(emptyRow(form.entries.at(-1)?.type))
  await nextTick()
  document.getElementById(`type-${form.entries.length - 1}`)?.focus()
}
const remove = (index: number) => {
  form.entries.splice(index, 1)
  form.clearErrors()
}
const save = () => send(false)

const send = (confirmed: boolean) => {
  // Las filas sin tocar se quitan de la pantalla: así cada error sale en la suya.
  form.entries = form.entries.filter(isFilled)
  form.entries.forEach((row) => (row.title ||= maintenanceTitles[row.type] ?? ''))
  if (!confirmed) form.confirmar_km = false
  form.post(route('maintenance.bulk.store', props.vehicle.id), {
    preserveScroll: true,
    onSuccess: () => {
      form.confirmar_km = false
    },
    onError: async (errors) => {
      const kmField = Object.keys(errors).find((field) => field.endsWith('.km_at_service')) as `entries.${number}.km_at_service` | undefined
      if (!confirmed && kmField && (await confirmKmJump(errors[kmField], () => form.clearErrors(kmField)))) {
        form.confirmar_km = true
        send(true)
      }
    },
  })
}
</script>

<template>
  <Head title="Pasar trabajos antiguos" />

  <WebLayout>
    <template #header>Pasar trabajos antiguos · {{ vehicle.brand }} {{ vehicle.model }}</template>

    <form class="mx-auto max-w-5xl space-y-4" novalidate @submit.prevent="save">
      <p class="max-w-prose text-muted-foreground">
        Saca las facturas o el libro de revisiones y pásalos de una vez, en el orden que quieras. Si no sabes el día exacto, pon el 1 de ese mes.
        La factura y las fotos se añaden luego, editando cada trabajo.
      </p>

      <ol class="space-y-3">
        <li
          v-for="(row, index) in form.entries"
          :key="index"
          class="grid grid-cols-2 items-start gap-3 rounded-xl border border-border bg-card p-4 lg:grid-cols-[10rem_1fr_9.5rem_8rem_7rem_2.5rem]"
        >
          <div class="space-y-1">
            <Label :for="`type-${index}`">Trabajo</Label>
            <select :id="`type-${index}`" v-model="row.type" class="h-10 w-full rounded-md border border-input bg-background px-2 text-sm">
              <option v-for="(label, value) in maintenanceTypes" :key="value" :value="value">{{ label }}</option>
            </select>
          </div>
          <div class="space-y-1">
            <Label :for="`title-${index}`">Qué se hizo</Label>
            <Input :id="`title-${index}`" v-model="row.title" maxlength="150" :placeholder="maintenanceTitles[row.type] ?? 'Descríbelo'" />
            <p v-if="error(index, 'title')" class="text-sm text-destructive">{{ error(index, 'title') }}</p>
          </div>
          <div class="space-y-1">
            <Label :for="`date-${index}`">Fecha</Label>
            <Input :id="`date-${index}`" v-model="row.service_date" type="date" :max="today()" />
            <p v-if="error(index, 'service_date')" class="text-sm text-destructive">{{ error(index, 'service_date') }}</p>
          </div>
          <div class="space-y-1">
            <Label :for="`km-${index}`">Km</Label>
            <Input :id="`km-${index}`" v-model="row.km_at_service" type="number" inputmode="numeric" min="0" />
            <p v-if="error(index, 'km_at_service')" class="text-sm text-destructive">{{ error(index, 'km_at_service') }}</p>
          </div>
          <div class="space-y-1">
            <Label :for="`cost-${index}`">Coste (€)</Label>
            <Input :id="`cost-${index}`" v-model="row.cost" type="number" inputmode="decimal" step="0.01" min="0" />
            <p v-if="error(index, 'cost')" class="text-sm text-destructive">{{ error(index, 'cost') }}</p>
          </div>
          <Button type="button" size="icon" variant="ghost" class="mt-6 justify-self-end" :aria-label="`Quitar la fila ${index + 1}`" @click="remove(index)">
            <Trash2 class="h-4 w-4" />
          </Button>
        </li>
      </ol>

      <div class="flex flex-wrap items-center justify-between gap-3">
        <Button type="button" variant="outline" :disabled="form.entries.length >= MAX_ROWS" @click="add"><Plus class="h-4 w-4" /> Otra fila</Button>
        <div class="flex gap-3">
          <Button as-child variant="ghost"><Link :href="route('maintenance.vehicle.index', vehicle.id)">Cancelar</Link></Button>
          <Button type="submit" :disabled="form.processing || !filled">
            {{ filled > 1 ? `Guardar ${filled} trabajos` : 'Guardar' }}
          </Button>
        </div>
      </div>
    </form>
  </WebLayout>
</template>
