<script setup lang="ts">
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import { Head } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import type { WizardStep } from '@/Components/Wizard.vue'
import Wizard from '@/Components/Wizard.vue'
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
  { id: 'purchase', label: '1. Compra', order: 1, icon: 'Car' },
  { id: 'transport', label: '2. Transporte', order: 2, icon: 'Truck' },
  { id: 'itv_inspection', label: '3. ITV', order: 3, icon: 'Search' },
  { id: 'taxes', label: '4. Impuestos', order: 4, icon: 'Calculator' },
  { id: 'dgt_registration', label: '5. DGT', order: 5, icon: 'FileCheck' },
  { id: 'plates', label: '6. Placas', order: 6, icon: 'CreditCard' },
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
  const { Car, Truck, Search, Calculator, FileCheck, CreditCard } = await import('lucide-vue-next')
  importSteps.forEach(step => {
    const icons = { Car, Truck, Search, Calculator, FileCheck, CreditCard }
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
      </div>
    </template>

    <div class="space-y-6 max-w-5xl mx-auto px-4">
      <!-- Wizard -->
      <Wizard
        ref="wizardRef"
        :steps="importSteps"
        :initial-step="vehicleImport.current_step"
      >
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
            :step-data="vehicleImport.step_data?.transport"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #itv_inspection="{ nextStep, prevStep }">
          <ItvInspection
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.itv_inspection"
            :itv-deadline="vehicleImport.itv_deadline"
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

        <template #dgt_registration="{ nextStep, prevStep }">
          <DgtRegistration
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.dgt_registration"
            @step-completed="handleStepCompleted"
          />
        </template>

        <template #plates="{ nextStep, prevStep }">
          <Plates
            :import-id="vehicleImport.id"
            :step-data="vehicleImport.step_data?.plates"
            :new-plate="vehicleImport.plate_new"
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
