<script setup lang="ts">
import { fuelTypes, type DataOrigin, type DataOriginField } from '@/lib/vehicle'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import KmPanel from '@/Components/KmPanel.vue'
import MaintenancePlan from '@/Components/MaintenancePlan.vue'
import PlateBadge from '@/Components/PlateBadge.vue'
import ServiceStamp from '@/Components/ServiceStamp.vue'
import TransferPanel from '@/Components/TransferPanel.vue'
import VehicleAlerts from '@/Components/VehicleAlerts.vue'
import VehicleIssues from '@/Components/VehicleIssues.vue'
import VehicleItv from '@/Components/VehicleItv.vue'
import VehicleMobileHero from '@/Components/VehicleMobileHero.vue'
import VehicleParts from '@/Components/VehicleParts.vue'
import VehicleSharePanel from '@/Components/VehicleSharePanel.vue'
import VehicleShareLinks from '@/Components/VehicleShareLinks.vue'
import VehicleTechnicalSheet from '@/Components/VehicleTechnicalSheet.vue'
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Separator } from '@/Components/ui/separator'
import { useConfirm } from '@/Composables/useConfirm'
import {
  ArrowLeft,
  Pencil,
  AlertTriangle,
  FileText,
  Wrench,
  TrendingUp,
  Car,
  Gauge,
  MessagesSquare, Wallet,
  Image as ImageIcon,
  Share2,
  Bell,
  ShieldCheck,
  Camera,
  CarFront,
  ClipboardList,
  Users,
  Plus,
  Receipt,
  Trash2,
  Download,
} from 'lucide-vue-next'
import { euros, formatDate, formatKm } from '@/lib/format'
import { maintenanceTypes } from '@/lib/maintenance'

interface Vehicle {
  id: number
  plate: string
  brand: string
  model: string
  year: number
  registration_date: string | null
  fuel_type: string
  eco_label: string | null
  emissions_co2: number | null
  official_consumption: number | null
  color: string
  current_km: number
  photo: string | null
  is_active: boolean
  data_origin: Partial<Record<DataOriginField, DataOrigin>> | null
  maintenance_entries: {
    id: number
    type: string
    title: string
    service_date: string
    km_at_service: number | null
    cost: string | null
    document_id: number | null
  }[]
  share_history: boolean
  share_invoices: boolean
  share_itv: boolean
  share_enabled: boolean
  share_expires_at: string | null
  share_issues: boolean
  share_private: boolean
  itv_is_turismo: boolean
  specs: InstanceType<typeof VehicleTechnicalSheet>['$props']['specs']
  parts: InstanceType<typeof VehicleParts>['$props']['parts']
}

const props = defineProps<{
  vehicle: Vehicle
  cover: string | null
  modelPageUrl: string
  shareUrl: string
  shareStats: { visits: number; last_visited_at: string | null }
  qr: string
  alertPanel: InstanceType<typeof VehicleAlerts>['$props']['panel']
  itvPanel: InstanceType<typeof VehicleItv>['$props']['panel']
  kmTimeline: InstanceType<typeof KmPanel>['$props']['timeline']
  maintenancePlan: InstanceType<typeof MaintenancePlan>['$props']['plan']
  transfer: InstanceType<typeof TransferPanel>['$props']['transfer']
  issues: InstanceType<typeof VehicleIssues>['$props']['issues']
  members: InstanceType<typeof VehicleSharePanel>['$props']['members']
  shareLinks: InstanceType<typeof VehicleShareLinks>['$props']['links']
  maintenanceTotal: number
}>()

const copied = ref(false)
const marketplaceCopied = ref(false)
const expiresAt = ref(props.vehicle.share_expires_at ?? '')
watch(() => props.vehicle.share_expires_at, (value) => { expiresAt.value = value ?? '' })
const { confirm, prompt } = useConfirm()

const shareSummary = computed(() => {
  const parts = ['marca, modelo, año y fotos del coche']
  if (props.vehicle.share_history) parts.push('historial de mantenimiento')
  if (props.vehicle.share_invoices) parts.push('facturas')
  if (props.vehicle.share_itv) parts.push('ITV')
  if (props.vehicle.share_issues) parts.push('averías abiertas')
  const details = props.vehicle.share_private
    ? 'También salen la matrícula y el bastidor completos.'
    : 'La matrícula sale parcial y el bastidor no sale.'
  return `Quien tenga el enlace ve ${parts.join(', ')}. ${details}`
})

const marketplaceText = computed(() => {
  const name = `${props.vehicle.brand} ${props.vehicle.model}${props.vehicle.year ? ` (${props.vehicle.year})` : ''}`
  return `${name}. Historial de mantenimiento en GarageOS: ${props.shareUrl}`
})

// Solo en la ficha del dueño: qué datos se rellenaron al elegir un motor del catálogo.
const fromCatalog = (field: DataOriginField) => props.vehicle.data_origin?.[field] === 'catalogo'

const lastJob = computed(() => props.vehicle.maintenance_entries[0])
const due = computed(() => props.alertPanel.rules.filter((rule) => rule.stage))
// Lo que un comprador echaría en falta antes de abrir el enlace.
const openIssues = computed(() => props.issues.filter((issue) => issue.is_open))
const missing = computed(() => [
  openIssues.value.length > 0 && !props.vehicle.share_issues && {
    text: openIssues.value.length === 1
      ? '1 avería abierta: no sale en el enlace ni en el PDF'
      : `${openIssues.value.length} averías abiertas: no salen en el enlace ni en el PDF`,
    action: 'Ver',
    tab: 'issues',
  },
  !props.cover && { text: 'Una foto del coche', action: 'Añadir', href: route('vehicles.photos.index', props.vehicle.id) },
  props.vehicle.maintenance_entries.length < 3 && { text: 'Al menos tres trabajos en el historial', action: 'Apuntar', href: route('maintenance.bulk', props.vehicle.id) },
  props.vehicle.maintenance_entries.some((entry) => !entry.document_id) && { text: 'La factura de los trabajos que no la tienen', action: 'Ver', href: route('maintenance.vehicle.index', props.vehicle.id) },
].filter((item) => !!item))
const hasDates = computed(() => props.alertPanel.rules.some((rule) => rule.is_active && (rule.trigger_date || rule.trigger_km)))
const oilInterval = computed(() => {
  const item = props.maintenancePlan.items.find((entry) => entry.type === 'aceite' && entry.has_data && entry.last_km !== null && entry.next_km !== null)
  return item && item.last_km !== null && item.next_km !== null ? { lastKm: item.last_km, nextKm: item.next_km } : null
})
const itvDate = computed(() => props.itvPanel.next_date ?? props.alertPanel.rules.find((rule) => rule.type === 'itv' && rule.trigger_date)?.trigger_date ?? null)

const saveShare = async (changes: {
  share_history?: boolean
  share_invoices?: boolean
  share_itv?: boolean
  share_enabled?: boolean
  share_expires_at?: string | null
  share_issues?: boolean
  share_private?: boolean
}) => {
  if (changes.share_invoices === true && !props.vehicle.share_invoices) {
    const confirmed = await confirm({
      title: 'Facturas en el enlace público',
      message: 'Las facturas pueden llevar tu DNI, tu dirección y la matrícula. ¿Seguro que quieres que cualquiera con el enlace pueda abrirlas?',
      confirmLabel: 'Sí, mostrarlas',
      destructive: true,
    })
    if (!confirmed) return
  }

  router.put(
    route('vehicles.share.update', props.vehicle.id),
    {
      share_history: props.vehicle.share_history,
      share_invoices: props.vehicle.share_invoices,
      share_itv: props.vehicle.share_itv,
      share_enabled: props.vehicle.share_enabled,
      share_expires_at: props.vehicle.share_expires_at,
      share_issues: props.vehicle.share_issues,
      share_private: props.vehicle.share_private,
      ...changes,
    },
    { preserveScroll: true, preserveState: true },
  )
}

const copyMarketplaceText = async () => {
  try {
    await navigator.clipboard.writeText(marketplaceText.value)
    marketplaceCopied.value = true
    setTimeout(() => (marketplaceCopied.value = false), 2000)
  } catch {
    prompt({ title: 'Copia el texto', text: marketplaceText.value })
  }
}

const copyLink = async () => {
  try {
    await navigator.clipboard.writeText(props.shareUrl)
    copied.value = true
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    prompt({ title: 'Copia el enlace', text: props.shareUrl })
  }
}

const regenerateLink = async () => {
  const confirmed = await confirm({
    title: 'Crear enlace nuevo',
    message: 'El enlace actual dejará de funcionar. ¿Crear uno nuevo?',
    confirmLabel: 'Crear enlace nuevo',
    destructive: true,
  })
  if (!confirmed) return
  router.post(route('vehicles.share.regenerate', props.vehicle.id), {}, { preserveScroll: true, preserveState: true })
}

const tabs = [
  { id: 'info', label: 'Ficha', icon: Car },
  { id: 'maintenance', label: 'Historial', icon: Wrench },
  { id: 'itv', label: 'ITV', icon: ShieldCheck },
  { id: 'issues', label: 'Averías', icon: AlertTriangle },
  { id: 'plan', label: 'Plan', icon: ClipboardList },
  { id: 'km', label: 'Km', icon: Gauge },
  { id: 'alerts', label: 'Avisos', icon: Bell },
  { id: 'share', label: 'Compartir', icon: Share2 },
]

const page = usePage()
const tabsBar = ref<HTMLElement | null>(null)

// La pestaña va en la dirección (#km) para volver a ella al recargar o enlazarla.
const tabFromHash = () => {
  const hash = window.location.hash.slice(1)
  return tabs.some((tab) => tab.id === hash) ? hash : null
}

const activeTab = ref(tabFromHash() ?? 'info')

// El hash puede cambiar sin recargar: enlaces a otra pestaña de la misma ficha o atrás/adelante.
const syncTabFromHash = () => {
  const tab = tabFromHash()
  if (tab) activeTab.value = tab
}

const onHashChange = () => syncTabFromHash()
onMounted(() => window.addEventListener('hashchange', onHashChange))
onBeforeUnmount(() => window.removeEventListener('hashchange', onHashChange))
watch(() => page.url, syncTabFromHash)

const openTab = async (id: string, scroll = false) => {
  activeTab.value = id
  window.history.replaceState(window.history.state, '', `#${id}`)
  if (scroll) {
    await nextTick()
    tabsBar.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

const activate = () => router.put(route('vehicles.activate', props.vehicle.id), {}, { preserveScroll: true })

const deactivate = async () => {
  const confirmed = await confirm({
    title: 'Desactivar coche',
    message: 'El coche dejará de aparecer como activo. No se borra nada y puedes volver a activarlo.',
    confirmLabel: 'Desactivar',
  })
  if (!confirmed) return
  router.put(route('vehicles.deactivate', props.vehicle.id), {}, { preserveScroll: true })
}

const deleteOpen = ref(false)
const deleteForm = useForm({ confirmation: '' })
const fullName = computed(() => `${props.vehicle.brand} ${props.vehicle.model}`)
const deleteMatches = computed(() => {
  const given = deleteForm.confirmation.trim().toLowerCase()
  const plate = props.vehicle.plate.replace(/[\s-]/g, '').toLowerCase()
  return given !== '' && (given.replace(/[\s-]/g, '') === plate || given.replace(/\s+/g, ' ') === fullName.value.trim().toLowerCase())
})
const openDelete = () => {
  deleteForm.clearErrors()
  deleteForm.confirmation = ''
  deleteOpen.value = true
}
const deleteVehicle = () => {
  deleteForm.delete(route('vehicles.destroy', props.vehicle.id), {
    preserveScroll: true,
    onError: () => undefined,
  })
}

const ecoLabelColors: Record<string, string> = {
  ECO: 'bg-green-500 text-white',
  C: 'bg-blue-500 text-white',
  B: 'bg-yellow-500 text-black',
  Zero: 'bg-sky-600 text-white',
}
</script>

<template>
  <Head :title="`${props.vehicle.brand} ${props.vehicle.model}`" />

  <WebLayout>
    <template #header>
      Mis coches
    </template>

    <div class="mx-auto max-w-4xl space-y-6">
      <VehicleMobileHero
        :vehicle="props.vehicle"
        :maintenance-total="props.maintenanceTotal"
        :cover-url="props.cover"
        :oil="oilInterval"
        :itv-date="itvDate"
        :itv-panel="props.itvPanel"
        @share="openTab('share', true)"
        @alerts="openTab('alerts', true)"
        @itv="openTab('itv', true)"
      />

      <div class="hidden space-y-4 lg:block">
        <Link
          :href="route('vehicles.photos.index', props.vehicle.id)"
          class="block overflow-hidden rounded-2xl"
          :aria-label="props.cover ? 'Ver las fotos' : 'Añadir una foto del coche'"
        >
          <img v-if="props.cover" :src="props.cover" alt="" class="h-44 w-full object-cover sm:h-56" />
          <span v-else class="flex h-24 w-full flex-col items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed border-input bg-card text-muted-foreground">
            <Camera class="h-5 w-5" />
            <span class="text-sm font-medium">Añadir una foto del coche</span>
          </span>
        </Link>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
          <div class="min-w-0 flex-1 basis-64 space-y-2">
            <h2 class="text-3xl font-bold">{{ props.vehicle.brand }} {{ props.vehicle.model }}</h2>
            <p class="flex flex-wrap items-center gap-3 text-base">
              <PlateBadge :plate="props.vehicle.plate" />
              <span class="tabular-nums text-muted-foreground">{{ formatKm(props.vehicle.current_km) }}</span>
            </p>
          </div>
          <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
            <Button as-child size="lg" class="w-full sm:w-auto">
              <Link :href="route('maintenance.create', props.vehicle.id)"><Plus class="h-4 w-4" /> Apuntar un trabajo</Link>
            </Button>
            <Button as-child size="lg" variant="outline" class="w-full sm:w-auto">
              <Link :href="route('quotes.create', { vehicle: props.vehicle.id })"><Receipt class="h-4 w-4" /> Pedir presupuesto</Link>
            </Button>
          </div>
        </div>
      </div>

      <ul v-if="due.length" class="divide-y divide-border rounded-xl border border-border bg-card">
        <li v-for="rule in due" :key="rule.id">
          <button type="button" class="flex w-full items-center gap-3 px-4 py-3 text-left text-sm font-medium" @click="openTab('alerts')">
            <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="rule.stage === 'vencida' ? 'bg-destructive' : 'bg-warning'" />
            {{ rule.message }}
          </button>
        </li>
      </ul>
      <p v-else-if="!hasDates" class="text-sm text-muted-foreground">
        Sin fechas apuntadas.
        <button type="button" class="font-medium text-primary underline" @click="openTab('alerts')">Pon la de la ITV o el seguro</button>
        y te avisamos antes.
      </p>

      <!-- Pestañas en una sola línea; en el móvil se desliza. -->
      <div ref="tabsBar" class="flex scroll-mt-4 gap-1 overflow-x-auto border-b border-border [scrollbar-width:none]">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          class="-mb-px flex shrink-0 items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium"
          :class="activeTab === tab.id ? 'border-primary text-primary' : 'border-transparent text-muted-foreground hover:text-foreground'"
          :aria-current="activeTab === tab.id ? 'page' : undefined"
          @click="openTab(tab.id)"
        >
          <component :is="tab.icon" class="hidden h-4 w-4 sm:block" />
          {{ tab.label }}
        </button>
      </div>

      <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start">
        <div class="min-w-0 space-y-6">
          <!-- Tab: Información -->
          <PageCard v-show="activeTab === 'info'" class="data-tab">
        <template #title>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-lg font-semibold">
              <Car class="h-5 w-5" />
              Datos del coche
            </CardTitle>
          </CardHeader>
        </template>

        <CardContent>
          <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
              <dt class="text-muted-foreground">
                Año
                <span v-if="fromCatalog('year')" class="ml-1.5 text-[11px] font-normal text-muted-foreground/80">catálogo</span>
              </dt>
              <dd class="font-medium">{{ props.vehicle.year }}</dd>
            </div>
            <div v-if="props.vehicle.registration_date">
              <dt class="text-muted-foreground">Matriculación</dt>
              <dd class="font-medium">{{ formatDate(props.vehicle.registration_date) }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">
                Combustible
                <span v-if="fromCatalog('fuel_type')" class="ml-1.5 text-[11px] font-normal text-muted-foreground/80">catálogo</span>
              </dt>
              <dd class="font-medium">{{ fuelTypes[props.vehicle.fuel_type] ?? props.vehicle.fuel_type }}</dd>
            </div>
            <div v-if="props.vehicle.eco_label">
              <dt class="text-muted-foreground">Etiqueta ambiental</dt>
              <dd class="font-medium">
                <Badge :class="ecoLabelColors[props.vehicle.eco_label]">
                  {{ props.vehicle.eco_label }}
                </Badge>
              </dd>
            </div>
            <div v-if="props.vehicle.emissions_co2">
              <dt class="text-muted-foreground">
                Emisiones CO2
                <span v-if="fromCatalog('emissions_co2')" class="ml-1.5 text-[11px] font-normal text-muted-foreground/80">catálogo</span>
              </dt>
              <dd class="font-medium">{{ props.vehicle.emissions_co2 }} g/km</dd>
            </div>
            <div v-if="props.vehicle.official_consumption">
              <dt class="text-muted-foreground">Consumo oficial</dt>
              <dd class="font-medium">{{ props.vehicle.official_consumption }} l/100km</dd>
            </div>
            <div v-if="props.vehicle.color">
              <dt class="text-muted-foreground">Color</dt>
              <dd class="font-medium">{{ props.vehicle.color }}</dd>
            </div>
          </dl>
        </CardContent>
      </PageCard>

      <!-- Tab: Ficha técnica -->
      <VehicleTechnicalSheet
        v-show="activeTab === 'info'"
        :vehicle-id="props.vehicle.id"
        :specs="props.vehicle.specs"
        :data-origin="props.vehicle.data_origin"
      />

      <!-- Tab: Piezas y medidas -->
      <VehicleParts v-show="activeTab === 'info'" :vehicle-id="props.vehicle.id" :parts="props.vehicle.parts" class="parts-tab" />

      <div v-show="activeTab === 'info'" class="grid gap-3 sm:grid-cols-2">
        <Link
          v-for="item in [
            { label: 'Fotos', href: route('vehicles.photos.index', props.vehicle.id), icon: ImageIcon },
            { label: 'Documentos', href: route('documents.vehicle.index', props.vehicle.id), icon: FileText },
            { label: 'Gastos', href: route('expenses.index', props.vehicle.id), icon: Wallet },
            { label: 'Enseñarlo en el club', href: route('club.edit', props.vehicle.id), icon: CarFront },
            { label: `Foro de ${props.vehicle.brand}`, href: route('community.index', { brand: props.vehicle.brand }), icon: MessagesSquare },
            { label: `Página de tu ${props.vehicle.brand} ${props.vehicle.model}`, href: props.modelPageUrl, icon: Users },
          ]"
          :key="item.label"
          :href="item.href"
          class="panel flex items-center gap-3 p-4 font-medium hover:border-primary"
        >
          <component :is="item.icon" class="h-5 w-5 text-primary" />
          {{ item.label }}
        </Link>
      </div>

      <!-- Tab: Mantenimiento -->
      <PageCard v-show="activeTab === 'maintenance'" title="Últimos trabajos">
        <p v-if="!props.vehicle.maintenance_entries.length" class="text-sm text-muted-foreground">
          Todavía no hay nada apuntado. Empieza por el último cambio de aceite: te avisaremos del siguiente.
        </p>
        <ul v-else class="divide-y divide-border">
          <li v-for="entry in props.vehicle.maintenance_entries" :key="entry.id" class="flex gap-4 py-3 text-sm">
            <ServiceStamp :date="entry.service_date" :km="entry.km_at_service" />
            <div class="min-w-0 flex-1">
              <p class="text-base font-medium">{{ entry.title }}</p>
              <p class="text-muted-foreground">{{ maintenanceTypes[entry.type] ?? entry.type }}</p>
              <p class="text-muted-foreground">
                <span v-if="entry.cost" class="tabular-nums text-foreground">{{ euros(entry.cost) }}. </span>
                {{ entry.document_id ? 'Con factura' : 'Sin factura' }}
              </p>
            </div>
          </li>
        </ul>
        <div class="mt-4 flex flex-wrap gap-2">
          <Button as-child size="sm">
            <Link :href="route('maintenance.create', props.vehicle.id)">Añadir</Link>
          </Button>
          <Button as-child size="sm" variant="outline">
            <Link :href="route('maintenance.vehicle.index', props.vehicle.id)">Ver todo</Link>
          </Button>
          <Button as-child size="sm" variant="ghost">
            <Link :href="route('maintenance.bulk', props.vehicle.id)">Pasar trabajos antiguos</Link>
          </Button>
        </div>
      </PageCard>

      <!-- Tab: Averías -->
      <VehicleItv
        v-show="activeTab === 'itv'"
        class="itv-tab"
        :vehicle-id="props.vehicle.id"
        :current-km="props.vehicle.current_km"
        :panel="props.itvPanel"
      />

      <PageCard v-show="activeTab === 'issues'" class="issues-tab" title="Averías">
        <VehicleIssues :vehicle-id="props.vehicle.id" :current-km="props.vehicle.current_km" :issues="props.issues" />
      </PageCard>

      <!-- Tab: Plan de mantenimiento -->
      <PageCard v-show="activeTab === 'plan'" class="plan-tab" title="Plan de mantenimiento">
        <MaintenancePlan :vehicle-id="props.vehicle.id" :plan="props.maintenancePlan" />
      </PageCard>

      <!-- Tab: Kilómetros -->
      <PageCard v-show="activeTab === 'km'" title="Kilómetros">
        <KmPanel :vehicle-id="props.vehicle.id" :timeline="props.kmTimeline" />
      </PageCard>

      <!-- Tab: Avisos -->
      <PageCard v-show="activeTab === 'alerts'" class="alerts-tab" title="Avisos">
        <VehicleAlerts :panel="props.alertPanel" />
      </PageCard>

      <!-- Tab: Compartir -->
      <PageCard v-show="activeTab === 'share'" v-if="missing.length" title="Antes de enseñarlo">
        <ul class="divide-y divide-border text-sm">
          <li v-for="item in missing" :key="item.text" class="flex items-center justify-between gap-3 py-2">
            <span>{{ item.text }}</span>
            <Button v-if="'tab' in item && item.tab" type="button" size="sm" variant="outline" @click="openTab(item.tab)">{{ item.action }}</Button>
            <Button v-else as-child size="sm" variant="outline"><Link :href="item.href">{{ item.action }}</Link></Button>
          </li>
        </ul>
      </PageCard>

      <PageCard v-show="activeTab === 'share'" class="share-tab" title="Compartir">
        <div class="space-y-4 text-sm">
          <label class="flex items-start gap-2">
            <input
              type="checkbox"
              class="mt-1"
              :checked="props.vehicle.share_enabled"
              @change="saveShare({ share_enabled: ($event.target as HTMLInputElement).checked })"
            />
            <span>
              Enlace encendido
              <span class="block text-muted-foreground">Si lo apagas, el enlace deja de funcionar para todo el mundo hasta que lo vuelvas a encender.</span>
            </span>
          </label>

          <p class="text-muted-foreground">{{ shareSummary }}</p>

          <label class="flex items-start gap-2">
            <input
              type="checkbox"
              class="mt-1"
              :checked="props.vehicle.share_history"
              @change="saveShare({ share_history: ($event.target as HTMLInputElement).checked })"
            />
            <span>Mostrar el historial de mantenimiento, con las fotos de cada trabajo</span>
          </label>

          <label class="flex items-start gap-2">
            <input
              type="checkbox"
              class="mt-1"
              :checked="props.vehicle.share_invoices"
              :disabled="!props.vehicle.share_history"
              @change="saveShare({ share_invoices: ($event.target as HTMLInputElement).checked })"
            />
            <span>
              Permitir abrir las facturas
              <span class="block text-muted-foreground">
                Suelen llevar tu nombre, DNI y dirección. Al subir una foto de la factura puedes taparlos; en un PDF, no.
              </span>
            </span>
          </label>

          <label class="flex items-start gap-2">
            <input
              type="checkbox"
              class="mt-1"
              :checked="props.vehicle.share_itv"
              @change="saveShare({ share_itv: ($event.target as HTMLInputElement).checked })"
            />
            <span>
              Mostrar la ITV
              <span class="block text-muted-foreground">
                {{ props.vehicle.share_itv ? 'La ITV sí sale en el enlace y en el informe en PDF.' : 'La ITV no sale en el enlace ni en el informe en PDF.' }}
                El documento solo se abre si además permites los documentos.
              </span>
            </span>
          </label>

          <label class="flex items-start gap-2">
            <input
              type="checkbox"
              class="mt-1"
              :checked="props.vehicle.share_issues"
              @change="saveShare({ share_issues: ($event.target as HTMLInputElement).checked })"
            />
            <span>
              Mostrar las averías abiertas
              <span class="block text-muted-foreground">Apagado por defecto. Marca esta casilla solo si quieres que el comprador las vea en el enlace.</span>
            </span>
          </label>

          <label class="flex items-start gap-2">
            <input
              type="checkbox"
              class="mt-1"
              :checked="props.vehicle.share_private"
              @change="saveShare({ share_private: ($event.target as HTMLInputElement).checked })"
            />
            <span>
              Mostrar la matrícula y el bastidor completos
              <span class="block text-muted-foreground">Si no lo marcas, la matrícula sale parcial (12•• •BC) y el bastidor no sale.</span>
            </span>
          </label>

          <div class="max-w-xs space-y-2">
            <Label for="share-expires-at">Caduca el (opcional)</Label>
            <Input
              id="share-expires-at"
              v-model="expiresAt"
              type="date"
              @change="saveShare({ share_expires_at: expiresAt || null })"
            />
            <p class="text-xs text-muted-foreground">Déjalo vacío si no quieres que caduque.</p>
          </div>

          <div class="flex flex-wrap items-center gap-4">
            <!-- Fondo blanco también en modo oscuro: si no, muchos móviles no leen el código. -->
            <img :src="props.qr" alt="Código QR del enlace" class="h-32 w-32 rounded-lg bg-white" />
            <p class="min-w-0 flex-1 basis-60 break-all rounded-lg bg-muted p-3">{{ props.shareUrl }}</p>
          </div>

          <div class="flex flex-wrap gap-2">
            <Button size="sm" @click="copyLink">{{ copied ? 'Copiado' : 'Copiar enlace' }}</Button>
            <Button size="sm" variant="outline" @click="copyMarketplaceText">
              {{ marketplaceCopied ? 'Texto copiado' : 'Copiar texto para Wallapop/Coches.net' }}
            </Button>
            <Button as-child size="sm" variant="outline">
              <a :href="props.shareUrl" target="_blank" rel="noopener">Ver como comprador</a>
            </Button>
            <Button as-child size="sm" variant="outline">
              <a :href="route('vehicles.report', props.vehicle.id)">Informe en PDF</a>
            </Button>
            <Button as-child size="sm" variant="outline">
              <a :href="route('vehicles.share.qr', props.vehicle.id)">Descargar QR</a>
            </Button>
            <Button size="sm" variant="ghost" @click="regenerateLink">Crear enlace nuevo</Button>
          </div>
          <p class="text-muted-foreground">
            {{ props.shareStats.visits === 0
              ? 'Todavía no se ha abierto el enlace.'
              : `${props.shareStats.visits} ${props.shareStats.visits === 1 ? 'visita' : 'visitas'}${props.shareStats.last_visited_at ? ` · última: ${formatDate(props.shareStats.last_visited_at)}` : ''}` }}
          </p>
          <p class="text-muted-foreground">
            El informe en PDF lleva siempre el historial y los km, aunque el enlace los oculte.
          </p>

          <Separator class="my-2" />
          <div class="space-y-3">
            <h3 class="font-medium">Enlaces con nombre</h3>
            <VehicleShareLinks :vehicle-id="props.vehicle.id" :links="props.shareLinks" />
          </div>
        </div>
      </PageCard>

      <PageCard v-show="activeTab === 'share'" class="members-tab" title="Compartir con alguien de casa">
        <VehicleSharePanel :vehicle-id="props.vehicle.id" :members="props.members" />
      </PageCard>

      <PageCard v-show="activeTab === 'share'" title="He vendido el coche">
        <TransferPanel :vehicle-id="props.vehicle.id" :transfer="props.transfer" />
      </PageCard>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-0">
          <PageCard title="Último trabajo">
            <div v-if="lastJob" class="space-y-3 text-sm">
              <div class="flex items-center gap-3">
                <ServiceStamp :date="lastJob.service_date" :km="lastJob.km_at_service" />
                <div class="min-w-0 flex-1">
                  <p class="text-sm text-muted-foreground">Lo último que le hiciste</p>
                  <p class="font-medium">{{ lastJob.title }}</p>
                </div>
              </div>
              <button type="button" class="text-sm font-medium text-primary underline" @click="openTab('maintenance')">Ver el historial</button>
            </div>
            <p v-else class="text-sm text-muted-foreground">Todavía no hay trabajos apuntados.</p>
          </PageCard>

          <div :class="activeTab === 'share' ? 'hidden lg:block' : ''">
            <PageCard title="Compartir">
              <div class="space-y-3 text-sm">
                <p class="text-muted-foreground">Enlace para que un comprador vea el historial del coche.</p>
                <div class="flex items-center gap-3">
                  <img :src="props.qr" alt="Código QR del enlace" class="h-20 w-20 shrink-0 rounded-lg bg-white" />
                  <p class="min-w-0 flex-1 break-all rounded-lg bg-muted p-2 text-xs">{{ props.shareUrl }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                  <Button type="button" size="sm" @click="copyLink">{{ copied ? 'Copiado' : 'Copiar enlace' }}</Button>
                  <Button type="button" size="sm" variant="outline" @click="openTab('share')">Más opciones</Button>
                </div>
              </div>
            </PageCard>
          </div>
        </aside>
      </div>

      <Separator />

      <div class="flex flex-wrap gap-3">
        <Button as-child variant="ghost" size="sm" class="rounded-lg">
          <Link :href="route('vehicles.index')">
            <ArrowLeft class="mr-2 h-4 w-4" />
            Volver
          </Link>
        </Button>
        <Button as-child size="sm" variant="outline" class="rounded-lg">
          <Link :href="route('vehicles.edit', props.vehicle.id)">
            <Pencil class="mr-2 h-4 w-4" />
            Editar
          </Link>
        </Button>
        <Button as-child variant="outline" size="sm" class="rounded-lg">
          <Link :href="route('marketplace.create', { vehicle: props.vehicle.id })">
            <TrendingUp class="mr-2 h-4 w-4" />
            Poner a la venta
          </Link>
        </Button>
        <Button v-if="props.vehicle.is_active" size="sm" variant="ghost" class="rounded-lg" @click="deactivate">Desactivar</Button>
        <Button v-else size="sm" variant="outline" class="rounded-lg" @click="activate">Volver a activar</Button>
        <Button size="sm" variant="ghost" class="rounded-lg text-destructive hover:text-destructive" @click="openDelete">
          <Trash2 class="mr-2 h-4 w-4" />
          Borrar coche
        </Button>
      </div>

      <Dialog v-model:open="deleteOpen">
        <DialogContent>
          <DialogHeader>
            <DialogTitle>¿Borrar {{ fullName }} para siempre?</DialogTitle>
            <DialogDescription>
              Se borrarán el historial, los documentos, las fotos, los avisos y los gastos de este coche.
              Esta acción no se puede deshacer.
            </DialogDescription>
          </DialogHeader>

          <div class="space-y-4">
            <p class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
              <Download class="h-4 w-4 shrink-0" />
              <span>Si quieres guardar una copia, puedes</span>
              <Link :href="route('data-export.index')" class="font-medium text-primary underline">descargar tus datos</Link>
              <span>antes de borrar.</span>
            </p>

            <div class="space-y-2">
              <Label for="delete-confirmation">
                Escribe la matrícula ({{ props.vehicle.plate }}) o el nombre del coche ({{ fullName }}) para confirmar
              </Label>
              <Input id="delete-confirmation" v-model="deleteForm.confirmation" autocomplete="off" />
              <p v-if="deleteForm.errors.confirmation" class="text-sm text-destructive">{{ deleteForm.errors.confirmation }}</p>
            </div>
          </div>

          <DialogFooter>
            <Button type="button" variant="outline" @click="deleteOpen = false">Cancelar</Button>
            <Button type="button" variant="destructive" :disabled="!deleteMatches || deleteForm.processing" @click="deleteVehicle">
              {{ deleteForm.processing ? 'Borrando…' : 'Borrar definitivamente' }}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  </WebLayout>
</template>
