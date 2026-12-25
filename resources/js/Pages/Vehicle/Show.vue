<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Head, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import VehicleAlerts from '@/Components/VehicleAlerts.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Separator } from '@/Components/ui/separator'
import {
  ArrowLeft,
  Pencil,
  FileText,
  Wrench,
  TrendingUp,
  Calendar,
  Fuel,
  Car,
  Image as ImageIcon,
  Share2,
  Bell,
} from 'lucide-vue-next'
import { cn } from '@/lib/utils'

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
  share_history: boolean
  share_invoices: boolean
  specs?: {
    engine_cc: number | null
    power_hp: number | null
    torque_nm: number | null
    transmission: string | null
    drive: string | null
    doors: number | null
    seats: number | null
  } | null
}

const props = defineProps<{
  vehicle: Vehicle
  shareUrl: string
  alertPanel: InstanceType<typeof VehicleAlerts>['$props']['panel']
}>()

const copied = ref(false)

const saveShare = (changes: { share_history?: boolean; share_invoices?: boolean }) => {
  router.put(
    route('vehicles.share.update', props.vehicle.id),
    {
      share_history: props.vehicle.share_history,
      share_invoices: props.vehicle.share_invoices,
      ...changes,
    },
    { preserveScroll: true, preserveState: true },
  )
}

const copyLink = async () => {
  try {
    await navigator.clipboard.writeText(props.shareUrl)
    copied.value = true
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    window.prompt('Copia el enlace:', props.shareUrl)
  }
}

const regenerateLink = () => {
  if (window.confirm('El enlace actual dejará de funcionar. ¿Crear uno nuevo?')) {
    router.post(route('vehicles.share.regenerate', props.vehicle.id), {}, { preserveScroll: true, preserveState: true })
  }
}

const activeTab = ref('info')

const tabs = [
  { id: 'info', label: 'Información', icon: Car },
  { id: 'specs', label: 'Ficha técnica', icon: Wrench },
  { id: 'photos', label: 'Fotos', icon: ImageIcon },
  { id: 'documents', label: 'Documentos', icon: FileText },
  { id: 'maintenance', label: 'Mantenimiento', icon: Wrench },
  { id: 'alerts', label: 'Avisos', icon: Bell },
  { id: 'share', label: 'Compartir', icon: Share2 },
]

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
      {{ props.vehicle.brand }} {{ props.vehicle.model }}
    </template>

    <div class="max-w-4xl space-y-6">
      <!-- Tabs -->
      <div class="flex flex-wrap gap-2 border-b border-border pb-2">
        <Button
          v-for="tab in tabs"
          :key="tab.id"
          :variant="activeTab === tab.id ? 'default' : 'ghost'"
          size="sm"
          @click="activeTab = tab.id"
          class="rounded-lg"
        >
          <component :is="tab.icon" class="mr-2 h-4 w-4" />
          {{ tab.label }}
        </Button>
      </div>

      <!-- Tab: Información -->
      <PageCard v-show="activeTab === 'info'" class="data-tab">
        <template #title>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-lg font-semibold">
              <Car class="h-5 w-5" />
              Datos del vehículo
            </CardTitle>
          </CardHeader>
        </template>

        <CardContent>
          <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
              <dt class="text-muted-foreground">Matrícula</dt>
              <dd class="font-medium">{{ props.vehicle.plate }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Año</dt>
              <dd class="font-medium">{{ props.vehicle.year }}</dd>
            </div>
            <div v-if="props.vehicle.registration_date">
              <dt class="text-muted-foreground">Matriculación</dt>
              <dd class="font-medium">{{ props.vehicle.registration_date }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Combustible</dt>
              <dd class="font-medium capitalize">{{ props.vehicle.fuel_type }}</dd>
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
              <dt class="text-muted-foreground">Emisiones CO2</dt>
              <dd class="font-medium">{{ props.vehicle.emissions_co2 }} g/km</dd>
            </div>
            <div v-if="props.vehicle.official_consumption">
              <dt class="text-muted-foreground">Consumo oficial</dt>
              <dd class="font-medium">{{ props.vehicle.official_consumption }} l/100km</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Km actuales</dt>
              <dd class="font-medium">{{ props.vehicle.current_km.toLocaleString() }} km</dd>
            </div>
            <div v-if="props.vehicle.color">
              <dt class="text-muted-foreground">Color</dt>
              <dd class="font-medium">{{ props.vehicle.color }}</dd>
            </div>
          </dl>
        </CardContent>
      </PageCard>

      <!-- Tab: Ficha técnica -->
      <PageCard v-show="activeTab === 'specs'" class="specs-tab">
        <template #title>
          <CardHeader class="pb-3">
            <CardTitle class="text-lg font-semibold">Especificaciones</CardTitle>
          </CardHeader>
        </template>

        <CardContent>
          <dl v-if="props.vehicle.specs" class="grid grid-cols-3 gap-4 text-sm">
            <div v-if="props.vehicle.specs.engine_cc">
              <dt class="text-muted-foreground">Cilindrada</dt>
              <dd class="font-medium">{{ props.vehicle.specs.engine_cc }} cc</dd>
            </div>
            <div v-if="props.vehicle.specs.power_hp">
              <dt class="text-muted-foreground">Potencia</dt>
              <dd class="font-medium">{{ props.vehicle.specs.power_hp }} CV</dd>
            </div>
            <div v-if="props.vehicle.specs.torque_nm">
              <dt class="text-muted-foreground">Par motor</dt>
              <dd class="font-medium">{{ props.vehicle.specs.torque_nm }} Nm</dd>
            </div>
            <div v-if="props.vehicle.specs.transmission">
              <dt class="text-muted-foreground">Transmisión</dt>
              <dd class="font-medium capitalize">{{ props.vehicle.specs.transmission }}</dd>
            </div>
            <div v-if="props.vehicle.specs.drive">
              <dt class="text-muted-foreground">Tracción</dt>
              <dd class="font-medium">{{ props.vehicle.specs.drive.toUpperCase() }}</dd>
            </div>
            <div v-if="props.vehicle.specs.doors">
              <dt class="text-muted-foreground">Puertas</dt>
              <dd class="font-medium">{{ props.vehicle.specs.doors }}</dd>
            </div>
            <div v-if="props.vehicle.specs.seats">
              <dt class="text-muted-foreground">Asientos</dt>
              <dd class="font-medium">{{ props.vehicle.specs.seats }}</dd>
            </div>
          </dl>
          <p v-else class="text-muted-foreground">No hay especificaciones registradas.</p>
        </CardContent>
      </PageCard>

      <!-- Tab: Fotos -->
      <PageCard v-show="activeTab === 'photos'" class="photos-tab">
        <template #title>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-lg font-semibold">
              <ImageIcon class="h-5 w-5" />
              Fotos del vehículo
            </CardTitle>
          </CardHeader>
        </template>

        <CardContent>
          <div class="flex flex-col items-center justify-center py-8">
            <ImageIcon class="h-16 w-16 text-muted-foreground/50 mb-4" />
            <p class="text-muted-foreground mb-4">Gestiona las fotos de tu vehículo</p>
            <Button as-child>
              <Link :href="route('vehicles.photos.index', props.vehicle.id)">
                Ver galería de fotos
              </Link>
            </Button>
          </div>
        </CardContent>
      </PageCard>

      <!-- Tab: Documentos -->
      <PageCard v-show="activeTab === 'documents'" class="documents-tab">
        <template #title>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-lg font-semibold">
              <FileText class="h-5 w-5" />
              Documentos
            </CardTitle>
          </CardHeader>
        </template>

        <CardContent>
          <div class="flex flex-col items-center justify-center py-8">
            <FileText class="h-16 w-16 text-muted-foreground/50 mb-4" />
            <p class="text-muted-foreground mb-4">Gestiona los documentos de tu vehículo</p>
            <Button as-child>
              <Link :href="route('documents.index', { vehicle: props.vehicle.id })">
                Ver documentos
              </Link>
            </Button>
          </div>
        </CardContent>
      </PageCard>

      <!-- Tab: Mantenimiento -->
      <PageCard v-show="activeTab === 'maintenance'" class="maintenance-tab">
        <template #title>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-lg font-semibold">
              <Wrench class="h-5 w-5" />
              Mantenimiento
            </CardTitle>
          </CardHeader>
        </template>

        <CardContent>
          <div class="flex flex-col items-center justify-center py-8">
            <Wrench class="h-16 w-16 text-muted-foreground/50 mb-4" />
            <p class="text-muted-foreground mb-4">Historial de mantenimiento</p>
            <Button as-child>
              <Link :href="route('maintenance.vehicle.index', props.vehicle.id)">
                Ver mantenimiento
              </Link>
            </Button>
          </div>
        </CardContent>
      </PageCard>

      <!-- Tab: Avisos -->
      <PageCard v-show="activeTab === 'alerts'" class="alerts-tab" title="Avisos">
        <VehicleAlerts :panel="props.alertPanel" />
      </PageCard>

      <!-- Tab: Compartir -->
      <PageCard v-show="activeTab === 'share'" class="share-tab" title="Enlace para compradores">
        <CardContent class="space-y-4 text-sm">
          <p class="text-muted-foreground">
            Quien tenga el enlace ve marca, modelo, año, matrícula, km, motor e ITV. Nunca el bastidor,
            lo que pagaste, los costes ni tus notas.
          </p>

          <label class="flex items-start gap-2">
            <input
              type="checkbox"
              class="mt-1"
              :checked="props.vehicle.share_history"
              @change="saveShare({ share_history: ($event.target as HTMLInputElement).checked })"
            />
            <span>Mostrar el historial de mantenimiento</span>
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
                Suelen llevar tu nombre, DNI y dirección: tápalos antes de subirlas.
              </span>
            </span>
          </label>

          <p class="break-all rounded-lg bg-muted p-3">{{ props.shareUrl }}</p>

          <div class="flex flex-wrap gap-2">
            <Button size="sm" @click="copyLink">{{ copied ? 'Copiado' : 'Copiar enlace' }}</Button>
            <Button as-child size="sm" variant="outline">
              <a :href="props.shareUrl" target="_blank" rel="noopener">Ver como comprador</a>
            </Button>
            <Button size="sm" variant="ghost" @click="regenerateLink">Crear enlace nuevo</Button>
          </div>
        </CardContent>
      </PageCard>

      <Separator />

      <div class="flex flex-wrap gap-3">
        <Button as-child variant="ghost" size="sm" class="rounded-lg">
          <Link :href="route('vehicles.index')">
            <ArrowLeft class="mr-2 h-4 w-4" />
            Volver
          </Link>
        </Button>
        <Button as-child size="sm" class="rounded-lg">
          <Link :href="route('vehicles.edit', props.vehicle.id)">
            <Pencil class="mr-2 h-4 w-4" />
            Editar
          </Link>
        </Button>
        <Button as-child variant="outline" size="sm" class="rounded-lg">
          <Link :href="route('marketplace.generate', props.vehicle.id)">
            <TrendingUp class="mr-2 h-4 w-4" />
            Informe de venta
          </Link>
        </Button>
      </div>
    </div>
  </WebLayout>
</template>
