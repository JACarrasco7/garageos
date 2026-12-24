<script setup lang="ts">
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import { Head } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Download } from 'lucide-vue-next'
import type { WizardStep } from '@/Components/Wizard.vue'
import Wizard from '@/Components/Wizard.vue'
import Purchase from './WizardSteps/Purchase.vue'
import Inspection from './WizardSteps/Inspection.vue'
import Offer from './WizardSteps/Offer.vue'
import VehicleInfo from './WizardSteps/VehicleInfo.vue'
import Contract from './WizardSteps/Contract.vue'
import Taxes from './WizardSteps/Taxes.vue'
import Registration from './WizardSteps/Registration.vue'
import Delivery from './WizardSteps/Delivery.vue'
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
  step_data?: any
  vehicle_details?: any
  workflow_version?: string
}

const props = defineProps<{
  vehicleImport: VehicleImport
}>()

const wizardRef = ref()
const showInfo = ref(false)

const importSteps: WizardStep[] = [
  { id: 'offer', label: '1. Búsqueda', order: 1, icon: 'Car' },
  { id: 'vehicle_info', label: '2. Info Vehículo', order: 2, icon: 'FileText' },
  { id: 'contract', label: '3. Contrato', order: 3, icon: 'FileCheck' },
  { id: 'inspection', label: '4. Inspección', order: 4, icon: 'Search' },
  { id: 'purchase', label: '5. Compra', order: 5, icon: 'ShoppingCart' },
  { id: 'taxes', label: '6. Fiscal', order: 6, icon: 'Calculator' },
  { id: 'registration', label: '7. ITV/Matrícula', order: 7, icon: 'FileText' },
  { id: 'delivery', label: '8. Entrega', order: 8, icon: 'Truck' },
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
      wizardRef.value?.goToStep(props.vehicleImport.can_advance_to?.value)
    }
  })
}

const handleStepCompleted = () => {
  if (props.vehicleImport.can_advance_to) {
    advanceToNextStep()
  }
}

const handleInspectionRejected = (reason: string) => {
  router.patch(route('import.reject', props.vehicleImport.id), {
    reason
  }, {
    preserveScroll: true,
    onSuccess: () => {
      router.visit(route('imports.show', props.vehicleImport.id))
    }
  })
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
  const { Car, Settings, FileCheck, Search, ShoppingCart, Calculator, FileText, Truck } = await import('lucide-vue-next')
  importSteps.forEach(step => {
    const icons = { Car, Settings, FileCheck, Search, ShoppingCart, Calculator, FileText, Truck }
    step.icon = icons[step.icon as keyof typeof icons] || Car
  })
}

loadIcons()
</script>

<template>
  <Head :title="`Importación ${vehicleImport.brand} ${vehicleImport.model}`" />
  <WebLayout>
    <template #header>
      <div class="flex flex-col">
        <h1 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white whitespace-nowrap">
          Importación {{ vehicleImport.origin_country === 'DE' ? 'Alemania' : 'Extranjero' }} → España
        </h1>
        <p class="text-xs text-slate-500 dark:text-slate-400">
          {{ vehicleImport.brand }} {{ vehicleImport.model }} ({{ vehicleImport.year }})
          <span v-if="vehicleImport.plate_original" class="ml-2 px-2 py-1 bg-white/60 dark:bg-white/5 rounded text-xs font-mono text-slate-500 dark:text-slate-400">
            {{ vehicleImport.plate_original }}
          </span>
        </p>
      </div>
    </template>

    <template #header-actions>
      <div class="flex items-center gap-2">
        <Badge variant="outline" class="text-xs px-3 py-1.5 bg-white/60 dark:bg-white/5 border-slate-200 dark:border-white/10 text-slate-500 dark:text-slate-400">
          {{ vehicleImport.documents_count }}/{{ vehicleImport.verified_documents_count }} docs
        </Badge>
        <Button
          variant="outline"
          size="sm"
          :title="'Descargar resumen PDF'"
          @click="router.get(route('import.summary', vehicleImport.id))"
        >
          <Download class="h-4 w-4" />
        </Button>
      </div>
    </template>

    <div class="space-y-6 max-w-5xl mx-auto px-4">
      <!-- Wizard -->
      <Wizard
        ref="wizardRef"
        :steps="importSteps"
        :initial-step="vehicleImport.current_step"
      >
        <template #offer="{ nextStep, prevStep }">
          <Offer
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.offer"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #vehicle_info="{ nextStep, prevStep }">
          <VehicleInfo
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.vehicle_info"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #contract="{ nextStep, prevStep }">
          <Contract
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.contract"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #inspection="{ nextStep, prevStep }">
          <Inspection
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.inspection"
            :vehicle-details="vehicleImport.vehicle_details"
            @step-completed="handleStepCompleted"
            @inspection-rejected="handleInspectionRejected"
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

        <template #taxes="{ nextStep, prevStep }">
          <Taxes
            :import-id="vehicleImport.id"
            :step-data="{ origin_country: vehicleImport.origin_country }"
            :vehicle-data="{ co2_emissions: vehicleImport.co2_emissions, year: vehicleImport.year }"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #registration="{ nextStep, prevStep }">
          <Registration
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.registration"
            :itv-deadline="vehicleImport.itv_deadline"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #delivery="{ nextStep, prevStep }">
          <Delivery
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.delivery"
            @step-completed="handleImportFinished"
            @import-finished="handleImportFinished"
          />
        </template>
      </Wizard>

      <!-- Verification Info Dialog -->
      <ImportVerificationInfo
        :open="showInfo"
        @open-change="showInfo = $event"
      />
    </div>
  </WebLayout>
</template>
