<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Badge } from '@/Components/ui/badge'
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/Components/ui/tabs'

export interface WizardStep {
  id: string
  label: string
  order: number
  icon: any
  disabled?: boolean
}

interface Props {
  steps: WizardStep[]
  initialStep?: string
  showProgress?: boolean
  allowStepNavigation?: boolean
  progressColor?: string
}

const props = withDefaults(defineProps<Props>(), {
  initialStep: '',
  showProgress: true,
  allowStepNavigation: true,
  progressColor: 'bg-gradient-to-r from-[#0A3A2F] to-[#FF8000]'
})

const emit = defineEmits<{
  'step-change': [step: string]
  'submit': []
}>()

const activeTab = ref<string>(props.initialStep || props.steps[0]?.id || '')

const currentStepData = computed(() => props.steps.find(s => s.id === activeTab.value))

const progressPercentage = computed(() => {
  const currentOrder = currentStepData.value?.order ?? 1
  return Math.round((currentOrder / props.steps.length) * 100)
})

const isStepCompleted = (stepId: string): boolean => {
  const currentOrder = currentStepData.value?.order ?? 1
  const stepOrder = props.steps.find(s => s.id === stepId)?.order ?? 1
  return stepOrder < currentOrder
}

const isStepActive = (stepOrder: number): boolean => {
  if (!props.allowStepNavigation) {
    const currentOrder = currentStepData.value?.order ?? 1
    return stepOrder === currentOrder
  }
  const currentOrder = currentStepData.value?.order ?? 1
  return stepOrder <= currentOrder + 1
}

const goToStep = (stepId: string) => {
  const step = props.steps.find(s => s.id === stepId)
  if (!step || !isStepActive(step.order) || step.disabled) return
  activeTab.value = stepId
  emit('step-change', stepId)
}

const nextStep = () => {
  const currentIndex = props.steps.findIndex(s => s.id === activeTab.value)
  if (currentIndex < props.steps.length - 1) {
    const nextId = props.steps[currentIndex + 1].id
    activeTab.value = nextId
    emit('step-change', nextId)
  }
}

const prevStep = () => {
  const currentIndex = props.steps.findIndex(s => s.id === activeTab.value)
  if (currentIndex > 0) {
    const prevId = props.steps[currentIndex - 1].id
    activeTab.value = prevId
    emit('step-change', prevId)
  }
}

const getStepIcon = (step: WizardStep) => {
  return step.icon
}

defineExpose({
  nextStep,
  prevStep,
  goToStep,
  currentStep: computed(() => activeTab.value),
  isFirstStep: computed(() => activeTab.value === props.steps[0]?.id),
  isLastStep: computed(() => activeTab.value === props.steps[props.steps.length - 1]?.id),
})

watch(() => props.initialStep, (newStep) => {
  if (newStep && newStep !== activeTab.value) {
    activeTab.value = newStep
  }
})
</script>

<template>
  <div class="space-y-6">
    <!-- Stepper Horizontal -->
    <div v-if="showProgress" class="glass-panel rounded-xl p-6 border border-white/20 dark:border-white/10 shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)] bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl">
      <!-- Progress Info -->
      <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
          <div class="h-2 w-48 md:w-64 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
            <div
              class="h-full rounded-full transition-all duration-700 ease-out"
              :class="progressColor || 'bg-gradient-to-r from-[#0A3A2F] to-[#FF8000]'"
              :style="{ width: `${progressPercentage}%` }"
            />
          </div>
          <span class="text-xs font-medium text-[#64748B] dark:text-slate-400">{{ progressPercentage }}%</span>
        </div>
        <span class="text-xs text-[#64748B] dark:text-slate-400">
          Paso {{ currentStepData?.order ?? 1 }} de {{ steps.length }}
        </span>
      </div>

      <!-- Step Connector -->
      <div class="flex items-start justify-between">
        <div
          v-for="(step, index) in steps"
          :key="step.id"
          class="flex flex-col items-center flex-1 relative"
        >
          <!-- Connector line -->
          <div
            v-if="index < steps.length - 1"
            class="absolute top-4 left-[calc(50%+20px)] right-[calc(50%+20px)] h-0.5 z-0"
            :class="isStepCompleted(step.id) ? 'bg-[#0A3A2F] dark:bg-[#22C55E]' : 'bg-slate-200 dark:bg-slate-700'"
          />

          <!-- Step Circle -->
          <button
            :disabled="!isStepActive(step.order) || step.disabled"
            class="relative z-10 flex flex-col items-center gap-1.5 group"
            @click="allowStepNavigation && isStepActive(step.order) ? goToStep(step.id) : null"
          >
            <!-- Circle -->
            <div
              class="flex items-center justify-center w-8 h-8 rounded-full border-2 transition-all duration-300"
              :class="[
                isStepCompleted(step.id)
                  ? 'bg-[#0A3A2F] border-[#0A3A2F] text-white dark:bg-[#22C55E] dark:border-[#22C55E]'
                  : activeTab === step.id
                    ? 'border-[#FF8000] bg-[#FF8000]/10 text-[#FF8000] shadow-[0_0_20px_rgba(255,128,0,0.3)]'
                    : isStepActive(step.order)
                      ? 'border-slate-300 dark:border-slate-600 bg-white dark:bg-transparent text-[#64748B]'
                      : 'border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-900 text-slate-300 dark:text-slate-700 cursor-not-allowed'
              ]"
            >
              <component :is="getStepIcon(step)" class="h-4 w-4" />
            </div>

            <!-- Label -->
            <span
              class="text-[10px] leading-tight text-center max-w-[80px] transition-colors hidden sm:block"
              :class="[
                isStepCompleted(step.id)
                  ? 'text-[#0A3A2F] dark:text-[#22C55E] font-medium'
                  : activeTab === step.id
                    ? 'text-[#FF8000] font-semibold'
                    : isStepActive(step.order)
                      ? 'text-[#64748B] dark:text-slate-400'
                      : 'text-slate-300 dark:text-slate-700'
              ]"
            >
              {{ step.label.replace(/^\d+\.\s*/, '') }}
            </span>
          </button>
        </div>
      </div>
    </div>

    <!-- Wizard Steps -->
    <Tabs v-model="activeTab" class="w-full">
      <!-- Tabs Content -->
      <TabsContent
        v-for="step in steps"
        :key="step.id"
        :value="step.id"
        class="mt-0 focus:outline-none focus:ring-0"
      >
        <div class="animate-in fade-in slide-in-from-bottom-2 duration-300">
          <slot :name="step.id" :step="step" :next-step="nextStep" :prev-step="prevStep" />
        </div>
      </TabsContent>
    </Tabs>
  </div>
</template>
