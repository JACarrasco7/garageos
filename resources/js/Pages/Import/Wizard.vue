<script setup lang="ts">
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import { Head } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Alert, AlertDescription, AlertTitle } from '@/Components/ui/alert'
import { Trophy, HelpCircle } from 'lucide-vue-next'
import type { WizardStep } from '@/Components/Wizard.vue'
import Wizard from '@/Components/Wizard.vue'
import Discovery from './WizardSteps/Discovery.vue'
import Verification from './WizardSteps/Verification.vue'
import Purchase from './WizardSteps/Purchase.vue'
import Transport from './WizardSteps/Transport.vue'
import ItvInspection from './WizardSteps/ItvInspection.vue'
import Taxes from './WizardSteps/Taxes.vue'
import DgtRegistration from './WizardSteps/DgtRegistration.vue'
import Plates from './WizardSteps/Plates.vue'
import ImportVerificationInfo from '@/Components/ImportVerificationInfo.vue'

interface VehicleImport {
  id: number
  plate_original: string | null
  plate_new: string | null
  brand: string
  model: string
  year: number
  co2_emissions: number | null
  origin_country: string
  purchase_date: string | null
  arrival_date: string | null
  itv_deadline: string | null
  current_step: string
  current_step_label: string
  current_step_order: number
  needs_homologation: boolean
  status: string
  progress_percentage: number
  documents_count: number
  verified_documents_count: number
  step_completion: Record<string, boolean>
  can_advance_to: { value: string; label: string } | null
  temporary_plates: any[]
}

const props = defineProps<{
  vehicleImport: VehicleImport
}>()

const wizardRef = ref()
const showInfo = ref(false)

const importSteps: WizardStep[] = [
  { id: 'discovery', label: '1. Búsqueda', order: 1, icon: 'Search' },
  { id: 'verification', label: '2. Verificación', order: 2, icon: 'Shield' },
  { id: 'purchase', label: '3. Compra', order: 3, icon: 'Car' },
  { id: 'transport', label: '4. Transporte', order: 4, icon: 'Truck' },
  { id: 'itv_inspection', label: '5. ITV', order: 5, icon: 'Search' },
  { id: 'taxes', label: '6. Impuestos', order: 6, icon: 'Calculator' },
  { id: 'dgt_registration', label: '7. DGT', order: 7, icon: 'FileCheck' },
  { id: 'plates', label: '8. Placas', order: 8, icon: 'CreditCard' },
]

const canAdvance = computed(() => props.vehicleImport.can_advance_to !== null)

const daysUntilItvDeadline = computed(() => {
  if (!props.vehicleImport.itv_deadline) return null
  const deadline = new Date(props.vehicleImport.itv_deadline)
  const today = new Date()
  return Math.ceil((deadline.getTime() - today.getTime()) / (1000 * 60 * 60 * 24))
})

const itvDeadlineStatus = computed(() => {
  const days = daysUntilItvDeadline.value
  if (days === null) return null
  if (days < 0) return { status: 'expired', color: 'bg-red-600', text: 'Expirado' }
  if (days <= 7) return { status: 'urgent', color: 'bg-orange-600', text: `¡Solo ${days} días!` }
  if (days <= 14) return { status: 'warning', color: 'bg-yellow-600', text: `${days} días restantes` }
  return { status: 'ok', color: 'bg-green-600', text: `${days} días restantes` }
})

const advanceToNextStep = () => {
  if (!props.vehicleImport.can_advance_to) return

  router.patch(route('import.update-step', props.vehicleImport.id), {
    step: props.vehicleImport.can_advance_to.value
  }, {
    preserveScroll: true,
    onSuccess: () => {
      wizardRef.value?.goToStep(props.vehicleImport.can_advance_to.value)
    }
  })
}

const handleStepCompleted = () => {
  if (props.vehicleImport.can_advance_to) {
    advanceToNextStep()
  }
}

const handleImportFinished = () => {
  router.visit(route('imports.show', props.vehicleImport.id))
}

const generateCertificate = () => {
  router.post(route('import.certificate', props.vehicleImport.id), {}, {
    onSuccess: (response: any) => {
      if (response?.props?.certificate_url) {
        window.open(response.props.certificate_url, '_blank')
      }
    }
  })
}

const loadIcons = async () => {
  const { Search, Shield, Car, Truck, Calculator, FileCheck, CreditCard } = await import('lucide-vue-next')
  importSteps.forEach(step => {
    const icons = { Search, Shield, Car, Truck, Calculator, FileCheck, CreditCard }
    step.icon = icons[step.icon as keyof typeof icons] || Search
  })
}

loadIcons()
</script>

<template>
  <Head :title="`Importación ${vehicleImport.brand} ${vehicleImport.model}`" />
  <WebLayout>
    <template #header>
      <div class="flex flex-col">
        <h1 class="text-lg font-semibold tracking-tight text-foreground whitespace-nowrap">
          Importación {{ vehicleImport.origin_country === 'DE' ? 'Alemania' : 'Extranjero' }} → España
        </h1>
        <p class="text-xs text-muted-foreground/70">
          {{ vehicleImport.brand }} {{ vehicleImport.model }} ({{ vehicleImport.year }})
          <span v-if="vehicleImport.plate_original" class="ml-2 px-2 py-1 bg-muted rounded text-sm">
            {{ vehicleImport.plate_original }}
          </span>
        </p>
      </div>
    </template>

    <template #header-actions>
      <Badge :variant="canAdvance ? 'default' : 'outline'" class="text-sm px-4 py-2">
        Progreso: {{ vehicleImport.progress_percentage }}%
      </Badge>
      <Badge variant="outline" class="text-sm px-4 py-2">
        {{ vehicleImport.documents_count }}/{{ vehicleImport.verified_documents_count }} documentos
      </Badge>
    </template>

    <div class="space-y-6">
      <!-- Payment Milestones Banner -->
      <div class="bg-gradient-to-r from-blue-50 to-purple-50 dark:from-blue-950 dark:to-purple-950 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
        <div class="flex items-center justify-between flex-wrap gap-4">
          <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
              <div class="h-2 w-2 rounded-full bg-green-600" />
              <span class="text-sm font-medium">H1: Reserva (20%)</span>
              <Badge variant="outline" class="text-xs">Completado</Badge>
            </div>
            <div class="flex items-center gap-2">
              <div :class="`h-2 w-2 rounded-full ${vehicleImport.current_step_order >= 2 ? 'bg-green-600' : 'bg-gray-400'}`" />
              <span class="text-sm font-medium">H2: Verificación (50%)</span>
              <Badge v-if="vehicleImport.current_step_order >= 2" variant="outline" class="text-xs">Pagado</Badge>
              <Badge v-else variant="secondary" class="text-xs">Pendiente</Badge>
            </div>
            <div class="flex items-center gap-2">
              <div :class="`h-2 w-2 rounded-full ${vehicleImport.current_step_order >= 8 ? 'bg-green-600' : 'bg-gray-400'}`" />
              <span class="text-sm font-medium">H3: Entrega (30%)</span>
              <Badge v-if="vehicleImport.current_step_order >= 8" variant="outline" class="text-xs">Pagado</Badge>
              <Badge v-else variant="secondary" class="text-xs">Pendiente</Badge>
            </div>
          </div>
          <div class="text-right">
            <p class="text-xs text-muted-foreground">Progreso total</p>
            <p class="text-lg font-bold text-blue-600 dark:text-blue-400">{{ vehicleImport.progress_percentage }}%</p>
          </div>
        </div>
      </div>

      <!-- Wizard -->
      <!-- ITV Deadline Alert -->
      <Alert v-if="vehicleImport.arrival_date && itvDeadlineStatus" :class="itvDeadlineStatus.color">
        <HelpCircle class="h-4 w-4" />
        <AlertTitle class="font-semibold">{{ itvDeadlineStatus.text }}</AlertTitle>
        <AlertDescription>
          Tienes {{ daysUntilItvDeadline }} días desde la llegada para pasar la ITV de importación.
          <span v-if="itvDeadlineStatus.status === 'urgent'" class="font-semibold">¡Actúa ahora!</span>
        </AlertDescription>
      </Alert>

      <!-- Wizard -->
      <Wizard
        ref="wizardRef"
        :steps="importSteps"
        :initial-step="vehicleImport.current_step"
      >
        <template #discovery="{ nextStep, prevStep }">
          <Discovery
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.discovery"
            :offer-details="vehicleImport.offer_details"
            @vehicle-found="handleStepCompleted"
          />
        </template>

        <template #verification="{ nextStep, prevStep }">
          <Verification
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.verification"
            :discovery-data="vehicleImport.discovery_data"
            @verification-certified="handleStepCompleted"
          />
        </template>

        <template #purchase="{ nextStep, prevStep }">
          <Purchase
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.purchase"
            :vehicle-details="vehicleImport.vehicle_details"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #transport="{ nextStep, prevStep }">
          <Transport
            :import-id="vehicleImport.id"
            :documents="[]"
            :step-data="{}"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #itv_inspection="{ nextStep, prevStep }">
          <ItvInspection
            :import-id="vehicleImport.id"
            :documents="[]"
            :step-data="{}"
            :itv-deadline="vehicleImport.itv_deadline"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #taxes="{ nextStep, prevStep }">
          <Taxes
            :import-id="vehicleImport.id"
            :documents="[]"
            :step-data="{ origin_country: vehicleImport.origin_country }"
            :vehicle-data="{ co2_emissions: vehicleImport.co2_emissions, year: vehicleImport.year }"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #dgt_registration="{ nextStep, prevStep }">
          <DgtRegistration
            :import-id="vehicleImport.id"
            :documents="[]"
            :step-data="{}"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #plates="{ nextStep, prevStep }">
          <Plates
            :import-id="vehicleImport.id"
            :documents="[]"
            :step-data="{}"
            :new-plate="vehicleImport.plate_new"
            @step-completed="handleStepCompleted"
            @import-finished="handleImportFinished"
          />
        </template>
      </Wizard>

      <!-- Certificate Generation -->
      <div v-if="vehicleImport.current_step_order >= 8" class="flex justify-center pt-4">
        <Button
          variant="outline"
          @click="generateCertificate"
        >
          <Trophy class="h-4 w-4 mr-2" />
          Generar Certificado de Importación
        </Button>
      </div>

      <!-- Floating Help Button -->
      <div class="fixed bottom-6 right-6 z-50">
        <Button
          size="lg"
          class="rounded-full shadow-lg bg-blue-600 hover:bg-blue-700"
          @click="showInfo = true"
        >
          <HelpCircle class="h-6 w-6" />
        </Button>
      </div>

      <!-- Verification Info Dialog -->
      <ImportVerificationInfo
        :open="showInfo"
        @open-change="showInfo = $event"
      />
    </div>
  </WebLayout>
</template>
