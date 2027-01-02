<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { AlertTriangle, ArrowLeft, LogOut, Wrench } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import JobPhotos from '@/Components/JobPhotos.vue'
import KmChart from '@/Components/KmChart.vue'
import PageCard from '@/Components/PageCard.vue'
import PlateBadge from '@/Components/PlateBadge.vue'
import VehicleParts from '@/Components/VehicleParts.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { euros, formatDate, formatKm, today } from '@/lib/format'
import { maintenanceTypes } from '@/lib/maintenance'
import { useConfirm } from '@/Composables/useConfirm'
import { useKmConfirmation } from '@/Composables/useKmConfirmation'

interface Entry {
  id: number
  type: string
  title: string
  description: string | null
  service_date: string
  km_at_service: number | null
  cost?: string | null
  invoice_url?: string | null
  photos?: string[]
  created_by_name?: string | null
}

interface Issue {
  id: number
  title: string
  description: string | null
  reported_date: string
  km: number
  created_by_name?: string | null
}

const props = defineProps<{
  vehicle: {
    id: number
    brand: string
    model: string
    plate: string
    year: number
    fuel_type: string
    current_km?: number
    vin?: string | null
    parts: InstanceType<typeof VehicleParts>['$props']['parts']
    owner: string | null
  }
  entries?: Entry[]
  issues?: Issue[]
  alerts?: { id: number; stage: 'proxima' | 'vencida'; message: string }[]
  kmTimeline?: {
    readings: { date: string; km: number; consistent: boolean; created_by_name?: string | null }[]
    consistent: boolean
  }
  photos?: { id: number; url: string; caption: string | null; category: string }[]
  documents?: { id: number; type: string; title: string | null; document_date: string | null; expiry_date: string | null; url: string; amount?: string | null }[]
  expenses?: { id: number; category: string; amount: string; spent_at: string; km: number | null; litres: string | null }[]
  itv?: {
    status: string
    status_label: string
    last_date: string | null
    last_result_label: string | null
    next_date: string | null
    estimated: boolean
    days_left: number | null
  } | null
  can?: { add_maintenance: boolean; update_km: boolean; add_issues: boolean }
}>()

const keep = { preserveScroll: true, preserveState: true }
const { confirmKmJump } = useKmConfirmation()

const kmForm = useForm({ km: '' as string | number, recorded_at: today(), confirmar_km: false })
const maintenanceForm = useForm({
  type: 'aceite',
  title: '',
  description: '',
  km_at_service: (props.vehicle.current_km ?? 0) as string | number,
  service_date: today(),
  cost: '',
  confirmar_km: false,
})
const issueForm = useForm({
  title: '',
  description: '',
  reported_date: today(),
  km: (props.vehicle.current_km ?? 0) as string | number,
  confirmar_km: false,
})

const newestReadings = computed(() => [...(props.kmTimeline?.readings ?? [])].reverse())
const photos = computed(() => props.photos ?? [])
const showMaintenanceForm = ref(false)
const showIssueForm = ref(false)

const saveKm = () => sendKm(false)

const sendKm = (confirmed: boolean) => {
  if (!confirmed) kmForm.confirmar_km = false
  kmForm.post(route('shared.vehicles.km.store', props.vehicle.id), {
    ...keep,
    onSuccess: () => {
      kmForm.reset('km')
      kmForm.confirmar_km = false
    },
    onError: async (errors) => {
      if (!confirmed && (await confirmKmJump(errors.km, () => kmForm.clearErrors('km')))) {
        kmForm.confirmar_km = true
        sendKm(true)
      }
    },
  })
}

const saveMaintenance = () => sendMaintenance(false)

const sendMaintenance = (confirmed: boolean) => {
  if (!confirmed) maintenanceForm.confirmar_km = false
  maintenanceForm.post(route('shared.vehicles.maintenance.store', props.vehicle.id), {
    ...keep,
    onSuccess: () => {
      maintenanceForm.reset('title', 'description', 'cost')
      maintenanceForm.confirmar_km = false
      showMaintenanceForm.value = false
    },
    onError: async (errors) => {
      if (!confirmed && (await confirmKmJump(errors.km_at_service, () => maintenanceForm.clearErrors('km_at_service')))) {
        maintenanceForm.confirmar_km = true
        sendMaintenance(true)
      }
    },
  })
}

const saveIssue = () => sendIssue(false)

const sendIssue = (confirmed: boolean) => {
  if (!confirmed) issueForm.confirmar_km = false
  issueForm.post(route('shared.vehicles.issues.store', props.vehicle.id), {
    ...keep,
    onSuccess: () => {
      issueForm.reset('title', 'description')
      issueForm.confirmar_km = false
      showIssueForm.value = false
    },
    onError: async (errors) => {
      if (!confirmed && (await confirmKmJump(errors.km, () => issueForm.clearErrors('km')))) {
        issueForm.confirmar_km = true
        sendIssue(true)
      }
    },
  })
}

const { confirm } = useConfirm()

const leave = async () => {
  const confirmed = await confirm({
    title: 'Dejar de compartir',
    message: '¿Dejar de compartir este coche? Podrás volver a entrar con otro enlace.',
    confirmLabel: 'Dejar de compartir',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('shared.vehicles.leave', props.vehicle.id))
}
</script>

<template>
  <Head :title="`${props.vehicle.brand} ${props.vehicle.model} · compartido`" />

  <WebLayout>
    <template #header>Compartidos conmigo</template>

    <div class="max-w-4xl space-y-6">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 space-y-2">
          <h2 class="text-3xl font-bold">{{ props.vehicle.brand }} {{ props.vehicle.model }}</h2>
          <p class="flex flex-wrap items-center gap-3 text-base">
            <PlateBadge :plate="props.vehicle.plate" />
            <span>{{ props.vehicle.year }}</span>
            <span v-if="props.vehicle.current_km !== undefined" class="tabular-nums text-muted-foreground">{{ formatKm(props.vehicle.current_km) }}</span>
          </p>
          <p v-if="props.vehicle.vin" class="text-sm text-muted-foreground">Bastidor: {{ props.vehicle.vin }}</p>
          <p v-if="props.vehicle.owner" class="text-sm text-muted-foreground">Compartido por {{ props.vehicle.owner }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
          <Button as-child size="sm" variant="ghost">
            <Link :href="route('vehicles.index')"><ArrowLeft class="h-4 w-4" /> Volver</Link>
          </Button>
          <Button type="button" size="sm" variant="outline" @click="leave">
            <LogOut class="h-4 w-4" /> Salir de este coche
          </Button>
        </div>
      </div>

      <ul v-if="props.alerts?.length" class="divide-y divide-border rounded-xl border border-border bg-card">
        <li v-for="alert in props.alerts ?? []" :key="alert.id" class="flex items-center gap-3 px-4 py-3 text-sm font-medium">
          <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="alert.stage === 'vencida' ? 'bg-destructive' : 'bg-warning'" />
          {{ alert.message }}
        </li>
      </ul>

      <PageCard v-if="props.itv" title="ITV">
        <div class="space-y-2 text-sm">
          <p class="flex flex-wrap items-center gap-2">
            <Badge variant="outline">{{ props.itv?.status_label }}</Badge>
            <span v-if="props.itv?.last_date" class="text-muted-foreground">Última: {{ formatDate(props.itv.last_date) }}</span>
            <span v-if="props.itv?.last_result_label" class="text-muted-foreground">· {{ props.itv.last_result_label }}</span>
          </p>
          <p v-if="props.itv?.next_date" class="font-medium">
            Válida hasta {{ formatDate(props.itv.next_date) }}
            <Badge v-if="props.itv.estimated" variant="outline" class="ml-1">Orientativa</Badge>
          </p>
        </div>
      </PageCard>

      <VehicleParts :vehicle-id="props.vehicle.id" :parts="props.vehicle.parts" read-only />

      <PageCard v-if="photos.length" title="Fotos del coche">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
          <a v-for="photo in photos" :key="photo.id" :href="photo.url" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg">
            <img :src="photo.url" :alt="photo.caption || 'Foto del coche'" width="400" height="256" loading="lazy" class="h-32 w-full object-cover" />
          </a>
        </div>
      </PageCard>

      <PageCard v-if="props.kmTimeline" title="Kilómetros">
        <form v-if="props.can?.update_km" class="flex flex-wrap items-end gap-3" @submit.prevent="saveKm">
          <div class="min-w-36 flex-1 space-y-1">
            <Label for="shared-km">Kilómetros</Label>
            <Input id="shared-km" v-model="kmForm.km" type="number" inputmode="numeric" min="1" required />
          </div>
          <div class="min-w-36 flex-1 space-y-1">
            <Label for="shared-km-date">Fecha</Label>
            <Input id="shared-km-date" v-model="kmForm.recorded_at" type="date" :max="today()" required />
          </div>
          <Button type="submit" :disabled="kmForm.processing">Guardar</Button>
        </form>
        <p v-if="kmForm.errors.km || kmForm.errors.recorded_at" class="mt-2 text-sm text-destructive">
          {{ kmForm.errors.km || kmForm.errors.recorded_at }}
        </p>

        <div class="mt-5 space-y-4">
          <KmChart :readings="props.kmTimeline?.readings ?? []" />
          <p v-if="!(props.kmTimeline?.readings?.length)" class="text-sm text-muted-foreground">Todavía no hay lecturas de kilómetros.</p>
          <ul v-else class="divide-y divide-border">
            <li v-for="(reading, index) in newestReadings" :key="index" class="flex items-center justify-between gap-3 py-2 text-sm">
              <span class="font-medium tabular-nums">{{ formatKm(reading.km) }}</span>
              <span class="text-right text-muted-foreground">
                {{ formatDate(reading.date) }}
                <span v-if="reading.created_by_name" class="block">Apuntado por {{ reading.created_by_name }}</span>
              </span>
            </li>
          </ul>
        </div>
      </PageCard>

      <PageCard v-if="props.entries !== undefined" title="Últimos mantenimientos">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
          <p class="max-w-prose text-sm text-muted-foreground">
            Lo que le han hecho al coche.
          </p>
          <Button v-if="props.can?.add_maintenance" type="button" size="sm" @click="showMaintenanceForm = !showMaintenanceForm">
            <Wrench v-if="!showMaintenanceForm" class="h-4 w-4" /> {{ showMaintenanceForm ? 'Cancelar' : 'Apuntar un mantenimiento' }}
          </Button>
        </div>

        <form v-if="showMaintenanceForm && props.can?.add_maintenance" class="mb-6 space-y-4 rounded-xl border border-border p-4" @submit.prevent="saveMaintenance">
          <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
              <Label for="shared-maintenance-type">Tipo</Label>
              <select
                id="shared-maintenance-type"
                v-model="maintenanceForm.type"
                class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm"
              >
                <option v-for="(label, value) in maintenanceTypes" :key="value" :value="value">{{ label }}</option>
              </select>
              <p v-if="maintenanceForm.errors.type" class="text-sm text-destructive">{{ maintenanceForm.errors.type }}</p>
            </div>
            <div class="space-y-2">
              <Label for="shared-maintenance-title">Título</Label>
              <Input id="shared-maintenance-title" v-model="maintenanceForm.title" maxlength="150" required />
              <p v-if="maintenanceForm.errors.title" class="text-sm text-destructive">{{ maintenanceForm.errors.title }}</p>
            </div>
            <div class="space-y-2">
              <Label for="shared-maintenance-date">Fecha</Label>
              <Input id="shared-maintenance-date" v-model="maintenanceForm.service_date" type="date" :max="today()" required />
              <p v-if="maintenanceForm.errors.service_date" class="text-sm text-destructive">{{ maintenanceForm.errors.service_date }}</p>
            </div>
            <div class="space-y-2">
              <Label for="shared-maintenance-km">Kilómetros</Label>
              <Input id="shared-maintenance-km" v-model="maintenanceForm.km_at_service" type="number" inputmode="numeric" min="0" required />
              <p v-if="maintenanceForm.errors.km_at_service" class="text-sm text-destructive">{{ maintenanceForm.errors.km_at_service }}</p>
            </div>
            <div class="space-y-2">
              <Label for="shared-maintenance-cost">Coste (opcional)</Label>
              <Input id="shared-maintenance-cost" v-model="maintenanceForm.cost" type="number" inputmode="decimal" step="0.01" min="0" />
              <p v-if="maintenanceForm.errors.cost" class="text-sm text-destructive">{{ maintenanceForm.errors.cost }}</p>
            </div>
          </div>
          <div class="space-y-2">
            <Label for="shared-maintenance-description">Descripción (opcional)</Label>
            <Textarea id="shared-maintenance-description" v-model="maintenanceForm.description" rows="3" maxlength="5000" />
            <p v-if="maintenanceForm.errors.description" class="text-sm text-destructive">{{ maintenanceForm.errors.description }}</p>
          </div>
          <div class="flex justify-end gap-2">
            <Button type="button" variant="ghost" @click="showMaintenanceForm = false">Cancelar</Button>
            <Button type="submit" :disabled="maintenanceForm.processing">
              {{ maintenanceForm.processing ? 'Guardando…' : 'Guardar' }}
            </Button>
          </div>
        </form>

        <p v-if="!(props.entries?.length)" class="text-sm text-muted-foreground">Todavía no hay mantenimientos apuntados.</p>
        <ul v-else class="divide-y divide-border">
          <li v-for="entry in props.entries ?? []" :key="entry.id" class="py-3 text-sm first:pt-0 last:pb-0">
            <p class="text-base font-medium">{{ entry.title }}</p>
            <p class="text-muted-foreground">
              {{ maintenanceTypes[entry.type] ?? entry.type }} · {{ formatDate(entry.service_date) }}<template v-if="entry.km_at_service !== null"> · {{ formatKm(entry.km_at_service) }}</template>
            </p>
            <p v-if="entry.cost !== undefined && entry.cost !== null" class="text-muted-foreground">{{ euros(entry.cost) }}</p>
            <p v-if="entry.description" class="mt-1 text-muted-foreground">{{ entry.description }}</p>
            <p v-if="entry.created_by_name" class="mt-1 text-muted-foreground">Apuntado por {{ entry.created_by_name }}</p>
            <JobPhotos v-if="entry.photos?.length" :urls="entry.photos" :title="entry.title" />
            <a
              v-if="entry.invoice_url"
              :href="entry.invoice_url"
              target="_blank"
              rel="noopener"
              class="mt-1 inline-flex items-center gap-1 text-sm text-primary underline"
            >
              Ver factura
            </a>
          </li>
        </ul>
      </PageCard>

      <PageCard v-if="props.issues !== undefined" title="Averías abiertas">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
          <p class="max-w-prose text-sm text-muted-foreground">Fallos que tiene el coche ahora mismo.</p>
          <Button v-if="props.can?.add_issues" type="button" size="sm" @click="showIssueForm = !showIssueForm">
            <AlertTriangle v-if="!showIssueForm" class="h-4 w-4" /> {{ showIssueForm ? 'Cancelar' : 'Apuntar una avería' }}
          </Button>
        </div>

        <form v-if="showIssueForm && props.can?.add_issues" class="mb-6 space-y-4 rounded-xl border border-border p-4" @submit.prevent="saveIssue">
          <div class="space-y-2">
            <Label for="shared-issue-title">Qué le pasa</Label>
            <Input id="shared-issue-title" v-model="issueForm.title" maxlength="150" required />
            <p v-if="issueForm.errors.title" class="text-sm text-destructive">{{ issueForm.errors.title }}</p>
          </div>
          <div class="space-y-2">
            <Label for="shared-issue-description">Detalles (opcional)</Label>
            <Textarea id="shared-issue-description" v-model="issueForm.description" rows="3" maxlength="5000" />
            <p v-if="issueForm.errors.description" class="text-sm text-destructive">{{ issueForm.errors.description }}</p>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div class="space-y-2">
              <Label for="shared-issue-date">Fecha</Label>
              <Input id="shared-issue-date" v-model="issueForm.reported_date" type="date" :max="today()" required />
              <p v-if="issueForm.errors.reported_date" class="text-sm text-destructive">{{ issueForm.errors.reported_date }}</p>
            </div>
            <div class="space-y-2">
              <Label for="shared-issue-km">Kilómetros</Label>
              <Input id="shared-issue-km" v-model="issueForm.km" type="number" inputmode="numeric" min="0" required />
              <p v-if="issueForm.errors.km" class="text-sm text-destructive">{{ issueForm.errors.km }}</p>
            </div>
          </div>
          <div class="flex justify-end gap-2">
            <Button type="button" variant="ghost" @click="showIssueForm = false">Cancelar</Button>
            <Button type="submit" :disabled="issueForm.processing">
              {{ issueForm.processing ? 'Guardando…' : 'Apuntar' }}
            </Button>
          </div>
        </form>

        <p v-if="!(props.issues?.length)" class="text-sm text-muted-foreground">No hay averías abiertas.</p>
        <ul v-else class="divide-y divide-border">
          <li v-for="issue in props.issues ?? []" :key="issue.id" class="py-3 text-sm first:pt-0 last:pb-0">
            <p class="flex flex-wrap items-center gap-2 font-medium">
              {{ issue.title }}
              <Badge variant="destructive">Abierta</Badge>
            </p>
            <p class="text-muted-foreground">
              {{ formatDate(issue.reported_date) }} · {{ formatKm(issue.km) }}
              <template v-if="issue.created_by_name"> · Apuntado por {{ issue.created_by_name }}</template>
            </p>
            <p v-if="issue.description" class="mt-1 text-muted-foreground">{{ issue.description }}</p>
          </li>
        </ul>
      </PageCard>

      <PageCard v-if="props.documents !== undefined" title="Documentos">
        <p v-if="!props.documents?.length" class="text-sm text-muted-foreground">No hay documentos para enseñar.</p>
        <ul v-else class="divide-y divide-border">
          <li v-for="document in props.documents ?? []" :key="document.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
            <span>
              {{ document.title || document.type }}
              <span v-if="document.document_date" class="text-muted-foreground"> · {{ formatDate(document.document_date) }}</span>
            </span>
            <a :href="document.url" target="_blank" rel="noopener" class="text-primary underline">Abrir</a>
          </li>
        </ul>
      </PageCard>

      <PageCard v-if="props.expenses !== undefined" title="Gastos">
        <p v-if="!props.expenses?.length" class="text-sm text-muted-foreground">Todavía no hay gastos apuntados.</p>
        <ul v-else class="divide-y divide-border">
          <li v-for="expense in props.expenses ?? []" :key="expense.id" class="flex items-center justify-between gap-3 py-2 text-sm">
            <span>{{ expense.category }} <span class="text-muted-foreground"> · {{ formatDate(expense.spent_at) }}</span></span>
            <span class="font-medium tabular-nums">{{ euros(expense.amount) }}</span>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
