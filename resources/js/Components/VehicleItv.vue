<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { CalendarCheck, FileText, ShieldCheck } from 'lucide-vue-next'
import PageCard from '@/Components/PageCard.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { formatDate, formatKm, today } from '@/lib/format'
import { itvDaysText } from '@/lib/vehicleHero'
import { useKmConfirmation } from '@/Composables/useKmConfirmation'

interface ItvHistoryItem {
  key: string
  id: number | null
  date: string | null
  station: string | null
  km: number | null
  result: string | null
  result_label: string | null
  defects: { leves: string[]; graves: string[] }
  created_by_name?: string | null
  document: { id: number; title: string | null; url: string } | null
  next_date: string | null
}

interface ItvRule {
  id: number
  trigger_date: string | null
  advance_days: number
  advance_km: number
  is_active: boolean
}

export interface ItvPanelData {
  status: 'sin_datos' | 'vigente' | 'caduca_pronto' | 'caducada' | 'desfavorable'
  status_label: string
  last_inspection: ItvHistoryItem | null
  next_date: string | null
  next_source: 'documento' | 'manual' | 'orientativa' | null
  estimated: boolean
  days_left: number | null
  second_visit_deadline?: string | null
  history: ItvHistoryItem[]
  is_turismo: boolean
  ask_date: boolean
  rule: ItvRule | null
}

const props = defineProps<{
  vehicleId: number
  currentKm: number
  panel: ItvPanelData
}>()

const results: Record<string, string> = {
  favorable: 'Favorable',
  favorable_con_defectos_leves: 'Favorable con defectos leves',
  desfavorable: 'Desfavorable',
  negativa: 'Negativa',
}

const statusClass = computed(() => {
  if (['caducada', 'desfavorable'].includes(props.panel.status)) return 'border-transparent bg-destructive text-destructive-foreground'
  if (props.panel.status === 'caduca_pronto') return 'border-transparent bg-warning text-foreground'
  if (props.panel.status === 'vigente') return 'border-transparent bg-green-500 text-white'
  return ''
})

const daysText = computed(() => itvDaysText(props.panel.days_left))
const nextIsDocument = computed(() => props.panel.next_source === 'documento')

const showForm = ref(false)
const form = useForm({
  service_date: today(),
  km: props.currentKm as string | number,
  station: '',
  result: '',
  defectos_leves: '',
  defectos_graves: '',
  next_date: '',
  document: null as File | null,
  confirmar_km: false,
})
const { confirmKmJump } = useKmConfirmation()

const splitLines = (value: string) =>
  value.split('\n').map((line) => line.trim()).filter(Boolean)

const onDocument = (files: FileList | null) => {
  form.document = files?.[0] ?? null
}

const save = () => send(false)

const send = (confirmed: boolean) => {
  if (!confirmed) form.confirmar_km = false
  form
    .transform((data) => ({
      ...data,
      defectos_leves: splitLines(data.defectos_leves),
      defectos_graves: splitLines(data.defectos_graves),
      next_date: data.next_date || null,
      station: data.station.trim() || null,
    }))
    .post(route('itv.store', props.vehicleId), {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        form.reset()
        form.service_date = today()
        form.km = props.currentKm
        showForm.value = false
      },
      onError: async (errors) => {
        if (!confirmed && (await confirmKmJump(errors.km, () => form.clearErrors('km')))) {
          form.confirmar_km = true
          send(true)
        }
      },
    })
}

const nextForm = useForm({ trigger_date: props.panel.next_date ?? '' })
watch(
  () => props.panel.next_date,
  (value) => {
    nextForm.trigger_date = value ?? ''
  },
)
const useSuggested = (date: string) => {
  nextForm.trigger_date = date
}

const saveNext = () => {
  const rule = props.panel.rule
  if (!rule) return

  nextForm
    .transform((data) => ({
      trigger_date: data.trigger_date || null,
      advance_days: rule.advance_days,
      advance_km: rule.advance_km,
      is_active: rule.is_active,
    }))
    .put(route('alert-rules.update', rule.id), { preserveScroll: true, preserveState: true })
}

const toggleTurismo = () => {
  router.put(route('itv.settings', props.vehicleId), { itv_is_turismo: !props.panel.is_turismo }, { preserveScroll: true, preserveState: true })
}
</script>

<template>
  <div class="space-y-6">
    <PageCard title="ITV">
      <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="space-y-1">
            <p class="text-sm text-muted-foreground">Estado</p>
            <Badge :class="statusClass">{{ panel.status_label }}</Badge>
          </div>
          <Button type="button" size="sm" variant="outline" @click="showForm = !showForm">
            {{ showForm ? 'Cerrar formulario' : 'Apuntar ITV' }}
          </Button>
        </div>

        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
          <div>
            <dt class="text-muted-foreground">Última inspección</dt>
            <dd class="font-medium">{{ panel.last_inspection?.date ? formatDate(panel.last_inspection.date) : '—' }}</dd>
            <dd v-if="panel.last_inspection?.result_label" class="text-muted-foreground">{{ panel.last_inspection.result_label }}</dd>
          </div>
          <div>
            <dt class="text-muted-foreground">Válida hasta</dt>
            <dd class="flex flex-wrap items-center gap-2 font-medium">
              {{ panel.next_date ? formatDate(panel.next_date) : 'Sin fecha' }}
              <Badge v-if="panel.estimated" variant="outline">Orientativa</Badge>
              <Badge v-else-if="nextIsDocument" variant="outline">Documento</Badge>
            </dd>
          </div>
          <div>
            <dt class="text-muted-foreground">Días que quedan</dt>
            <dd class="font-medium" :class="panel.days_left !== null && panel.days_left < 0 ? 'text-destructive' : ''">
              {{ daysText ?? '—' }}
            </dd>
          </div>
        </dl>

        <p v-if="panel.second_visit_deadline" class="text-sm font-medium text-destructive">
          ITV desfavorable: tienes hasta el {{ formatDate(panel.second_visit_deadline) }} para pasar la segunda visita.
        </p>
        <p v-if="panel.estimated" class="text-sm text-muted-foreground">
          La fecha es orientativa para un turismo particular: 4 años, cada 2 hasta los 10 y después cada año.
          Manda la fecha que ponga tu documento o que indiques aquí.
        </p>
        <p v-else-if="panel.ask_date" class="text-sm text-muted-foreground">
          {{ panel.is_turismo ? 'Falta la fecha de matriculación para estimarla.' : 'Este vehículo no es un turismo particular: indica la fecha de la próxima ITV.' }}
        </p>

        <form v-if="panel.rule" class="flex flex-wrap items-end gap-3 rounded-lg border border-border p-3" @submit.prevent="saveNext">
          <div class="min-w-40 flex-1 space-y-1">
            <Label for="itv-next-date">Próxima ITV</Label>
            <Input id="itv-next-date" v-model="nextForm.trigger_date" type="date" />
            <p v-if="nextForm.errors.trigger_date" class="text-sm text-destructive">{{ nextForm.errors.trigger_date }}</p>
          </div>
          <Button type="submit" size="sm" :disabled="nextForm.processing">Guardar fecha</Button>
          <Button v-if="panel.estimated && panel.next_date" type="button" size="sm" variant="ghost" @click="useSuggested(panel.next_date)">
            Usar la orientativa
          </Button>
        </form>

        <label class="flex items-start gap-2 text-sm">
          <input type="checkbox" class="mt-1" :checked="panel.is_turismo" @change="toggleTurismo" />
          <span>
            Es un turismo particular
            <span class="block text-muted-foreground">Si lo desmarcas, no se estima la próxima ITV y se pide la fecha.</span>
          </span>
        </label>
      </div>
    </PageCard>

    <PageCard v-if="showForm" title="Apuntar inspección de ITV">
      <form class="space-y-4" @submit.prevent="save">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="space-y-1">
            <Label for="itv-date">Fecha de la inspección</Label>
            <Input id="itv-date" v-model="form.service_date" type="date" :max="today()" required />
            <p v-if="form.errors.service_date" class="text-sm text-destructive">{{ form.errors.service_date }}</p>
          </div>
          <div class="space-y-1">
            <Label for="itv-km">Kilómetros (opcional)</Label>
            <Input id="itv-km" v-model="form.km" type="number" inputmode="numeric" min="0" />
            <p class="text-xs text-muted-foreground">Puedes dejarlo vacío si no los sabes.</p>
            <p v-if="form.errors.km" class="text-sm text-destructive">{{ form.errors.km }}</p>
          </div>
          <div class="space-y-1">
            <Label for="itv-station">Estación (opcional)</Label>
            <Input id="itv-station" v-model="form.station" maxlength="150" />
            <p v-if="form.errors.station" class="text-sm text-destructive">{{ form.errors.station }}</p>
          </div>
          <div class="space-y-1">
            <Label for="itv-result">Resultado</Label>
            <select id="itv-result" v-model="form.result" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm" required>
              <option value="">Elige el resultado</option>
              <option v-for="(label, value) in results" :key="value" :value="value">{{ label }}</option>
            </select>
            <p v-if="form.errors.result" class="text-sm text-destructive">{{ form.errors.result }}</p>
          </div>
          <div class="space-y-1">
            <Label for="itv-next">Próxima ITV (opcional)</Label>
            <Input id="itv-next" v-model="form.next_date" type="date" />
            <p v-if="form.errors.next_date" class="text-sm text-destructive">{{ form.errors.next_date }}</p>
          </div>
          <div class="space-y-1">
            <Label for="itv-document">Documento (opcional)</Label>
            <input
              id="itv-document"
              type="file"
              accept="application/pdf,image/jpeg,image/png,image/webp,image/heic,image/heif"
              class="block w-full text-sm text-muted-foreground file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-sm file:text-foreground"
              @change="onDocument(($event.target as HTMLInputElement).files)"
            />
            <p v-if="form.errors.document" class="text-sm text-destructive">{{ form.errors.document }}</p>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="space-y-1">
            <Label for="itv-light">Defectos leves (uno por línea)</Label>
            <Textarea id="itv-light" v-model="form.defectos_leves" rows="3" />
          </div>
          <div class="space-y-1">
            <Label for="itv-serious">Defectos graves (uno por línea)</Label>
            <Textarea id="itv-serious" v-model="form.defectos_graves" rows="3" />
          </div>
        </div>

        <div class="flex flex-wrap justify-end gap-2">
          <Button type="button" variant="ghost" size="sm" @click="showForm = false">Cancelar</Button>
          <Button type="submit" size="sm" :disabled="form.processing">
            {{ form.processing ? 'Guardando…' : 'Guardar ITV' }}
          </Button>
        </div>
      </form>
    </PageCard>

    <PageCard title="Historial de ITV">
      <p v-if="!panel.history.length" class="text-sm text-muted-foreground">
        Todavía no hay inspecciones apuntadas.
      </p>
      <ul v-else class="divide-y divide-border">
        <li v-for="item in panel.history" :key="item.key" class="space-y-2 py-4 first:pt-0 last:pb-0">
          <div class="flex flex-wrap items-center gap-2">
            <CalendarCheck class="h-4 w-4 text-primary" />
            <span class="font-medium">{{ item.date ? formatDate(item.date) : 'Sin fecha' }}</span>
            <Badge v-if="item.result_label" variant="outline">{{ item.result_label }}</Badge>
            <span v-if="item.km" class="text-sm text-muted-foreground">{{ formatKm(item.km) }}</span>
          </div>
          <p v-if="item.station" class="text-sm text-muted-foreground">{{ item.station }}</p>
          <p v-if="item.created_by_name" class="text-sm text-muted-foreground">Apuntado por {{ item.created_by_name }}</p>
          <div v-if="item.defects.leves.length || item.defects.graves.length" class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
            <div v-if="item.defects.leves.length">
              <p class="font-medium">Defectos leves</p>
              <ul class="list-disc pl-5 text-muted-foreground">
                <li v-for="defect in item.defects.leves" :key="defect">{{ defect }}</li>
              </ul>
            </div>
            <div v-if="item.defects.graves.length">
              <p class="font-medium text-destructive">Defectos graves</p>
              <ul class="list-disc pl-5 text-muted-foreground">
                <li v-for="defect in item.defects.graves" :key="defect">{{ defect }}</li>
              </ul>
            </div>
          </div>
          <a
            v-if="item.document"
            :href="item.document.url"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1 text-sm text-primary underline"
          >
            <FileText class="h-3.5 w-3.5" />
            {{ item.document.title || 'Ver documento' }}
          </a>
        </li>
      </ul>
      <div v-if="panel.status === 'sin_datos'" class="mt-4 flex items-center gap-2 text-sm text-muted-foreground">
        <ShieldCheck class="h-4 w-4" />
        Apunta la última ITV para ver aquí el historial y la próxima fecha.
      </div>
    </PageCard>
  </div>
</template>
