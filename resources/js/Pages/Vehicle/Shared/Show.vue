<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { AlertTriangle, ArrowLeft, LogOut, Wrench } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import KmChart from '@/Components/KmChart.vue'
import PageCard from '@/Components/PageCard.vue'
import PlateBadge from '@/Components/PlateBadge.vue'
import VehicleParts from '@/Components/VehicleParts.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { formatDate, formatKm, today } from '@/lib/format'
import { maintenanceTypes } from '@/lib/maintenance'
import { useConfirm } from '@/Composables/useConfirm'

interface Entry {
  id: number
  type: string
  title: string
  description: string | null
  service_date: string
  km_at_service: number
}

interface Issue {
  id: number
  title: string
  description: string | null
  reported_date: string
  km: number
}

const props = defineProps<{
  vehicle: {
    id: number
    brand: string
    model: string
    plate: string
    year: number
    fuel_type: string
    current_km: number
    parts: InstanceType<typeof VehicleParts>['$props']['parts']
    owner: string | null
  }
  entries: Entry[]
  issues: Issue[]
  alerts: { id: number; stage: 'proxima' | 'vencida'; message: string }[]
  kmTimeline: {
    readings: { date: string; km: number; consistent: boolean }[]
    consistent: boolean
  }
}>()

const keep = { preserveScroll: true, preserveState: true }

const kmForm = useForm({ km: '' as string | number, recorded_at: today() })
const maintenanceForm = useForm({
  type: 'aceite',
  title: '',
  description: '',
  km_at_service: props.vehicle.current_km as string | number,
  service_date: today(),
  cost: '',
})
const issueForm = useForm({
  title: '',
  description: '',
  reported_date: today(),
  km: props.vehicle.current_km as string | number,
})

const newestReadings = computed(() => [...props.kmTimeline.readings].reverse())
const showMaintenanceForm = ref(false)
const showIssueForm = ref(false)

const saveKm = () =>
  kmForm.post(route('shared.vehicles.km.store', props.vehicle.id), {
    ...keep,
    onSuccess: () => kmForm.reset('km'),
  })

const saveMaintenance = () =>
  maintenanceForm.post(route('shared.vehicles.maintenance.store', props.vehicle.id), {
    ...keep,
    onSuccess: () => {
      maintenanceForm.reset('title', 'description', 'cost')
      showMaintenanceForm.value = false
    },
  })

const saveIssue = () =>
  issueForm.post(route('shared.vehicles.issues.store', props.vehicle.id), {
    ...keep,
    onSuccess: () => {
      issueForm.reset('title', 'description')
      showIssueForm.value = false
    },
  })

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
          <h1 class="text-3xl font-bold">{{ props.vehicle.brand }} {{ props.vehicle.model }}</h1>
          <p class="flex flex-wrap items-center gap-3 text-base">
            <PlateBadge :plate="props.vehicle.plate" />
            <span>{{ props.vehicle.year }}</span>
            <span class="tabular-nums text-muted-foreground">{{ formatKm(props.vehicle.current_km) }}</span>
          </p>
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

      <ul v-if="props.alerts.length" class="divide-y divide-border rounded-xl border border-border bg-card">
        <li v-for="alert in props.alerts" :key="alert.id" class="flex items-center gap-3 px-4 py-3 text-sm font-medium">
          <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="alert.stage === 'vencida' ? 'bg-destructive' : 'bg-warning'" />
          {{ alert.message }}
        </li>
      </ul>

      <VehicleParts :vehicle-id="props.vehicle.id" :parts="props.vehicle.parts" read-only />

      <PageCard title="Kilómetros">
        <form class="flex flex-wrap items-end gap-3" @submit.prevent="saveKm">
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
          <KmChart :readings="props.kmTimeline.readings" />
          <p v-if="!props.kmTimeline.readings.length" class="text-sm text-muted-foreground">Todavía no hay lecturas de kilómetros.</p>
          <ul v-else class="divide-y divide-border">
            <li v-for="(reading, index) in newestReadings" :key="index" class="flex items-center justify-between gap-3 py-2 text-sm">
              <span class="font-medium tabular-nums">{{ formatKm(reading.km) }}</span>
              <span class="text-muted-foreground">{{ formatDate(reading.date) }}</span>
            </li>
          </ul>
        </div>
      </PageCard>

      <PageCard title="Últimos mantenimientos">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
          <p class="max-w-prose text-sm text-muted-foreground">
            Lo que le han hecho al coche. Sin costes ni facturas: eso lo guarda su dueño.
          </p>
          <Button type="button" size="sm" @click="showMaintenanceForm = !showMaintenanceForm">
            <Wrench v-if="!showMaintenanceForm" class="h-4 w-4" /> {{ showMaintenanceForm ? 'Cancelar' : 'Apuntar un mantenimiento' }}
          </Button>
        </div>

        <form v-if="showMaintenanceForm" class="mb-6 space-y-4 rounded-xl border border-border p-4" @submit.prevent="saveMaintenance">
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

        <p v-if="!props.entries.length" class="text-sm text-muted-foreground">Todavía no hay mantenimientos apuntados.</p>
        <ul v-else class="divide-y divide-border">
          <li v-for="entry in props.entries" :key="entry.id" class="py-3 text-sm first:pt-0 last:pb-0">
            <p class="text-base font-medium">{{ entry.title }}</p>
            <p class="text-muted-foreground">
              {{ maintenanceTypes[entry.type] ?? entry.type }} · {{ formatDate(entry.service_date) }} · {{ formatKm(entry.km_at_service) }}
            </p>
            <p v-if="entry.description" class="mt-1 text-muted-foreground">{{ entry.description }}</p>
          </li>
        </ul>
      </PageCard>

      <PageCard title="Averías abiertas">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
          <p class="max-w-prose text-sm text-muted-foreground">Fallos que tiene el coche ahora mismo.</p>
          <Button type="button" size="sm" @click="showIssueForm = !showIssueForm">
            <AlertTriangle v-if="!showIssueForm" class="h-4 w-4" /> {{ showIssueForm ? 'Cancelar' : 'Apuntar una avería' }}
          </Button>
        </div>

        <form v-if="showIssueForm" class="mb-6 space-y-4 rounded-xl border border-border p-4" @submit.prevent="saveIssue">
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

        <p v-if="!props.issues.length" class="text-sm text-muted-foreground">No hay averías abiertas.</p>
        <ul v-else class="divide-y divide-border">
          <li v-for="issue in props.issues" :key="issue.id" class="py-3 text-sm first:pt-0 last:pb-0">
            <p class="flex flex-wrap items-center gap-2 font-medium">
              {{ issue.title }}
              <Badge variant="destructive">Abierta</Badge>
            </p>
            <p class="text-muted-foreground">{{ formatDate(issue.reported_date) }} · {{ formatKm(issue.km) }}</p>
            <p v-if="issue.description" class="mt-1 text-muted-foreground">{{ issue.description }}</p>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
