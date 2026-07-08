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
  progressColor: 'from-blue-600 to-purple-600'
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
    <!-- Progress Bar -->
    <div v-if="showProgress" class="bg-card rounded-lg p-6 border">
      <div class="flex items-center gap-4 mb-4">
        <div class="h-3 flex-1 bg-muted rounded-full overflow-hidden">
          <div
            class="h-full bg-gradient-to-r transition-all duration-500"
            :class="progressColor"
            :style="{ width: `${progressPercentage}%` }"
          />
        </div>
        <span class="text-sm font-medium whitespace-nowrap min-w-[120px]">
          Paso {{ currentStepData?.order ?? 1 }} de {{ steps.length }}
        </span>
      </div>
      <div class="flex flex-wrap gap-2">
        <Badge
          v-for="step in steps"
          :key="step.id"
          :class="[
            'cursor-pointer transition-all',
            isStepCompleted(step.id) ? 'bg-green-600 hover:bg-green-700' :
            activeTab === step.id ? 'bg-blue-600' :
            isStepActive(step.order) ? 'bg-muted' : 'opacity-50 bg-muted'
          ]"
          @click="allowStepNavigation ? goToStep(step.id) : null"
        >
          {{ step.label }}
        </Badge>
      </div>
    </div>

    <!-- Wizard Steps -->
    <Tabs v-model="activeTab" class="w-full">
      <TabsList class="grid w-full" :class="`grid-cols-${steps.length}`">
        <TabsTrigger
          v-for="step in steps"
          :key="step.id"
          :value="step.id"
          :disabled="!isStepActive(step.order) || step.disabled"
          class="flex flex-col items-center gap-1 py-3 text-xs"
        >
          <component :is="getStepIcon(step)" class="h-4 w-4" />
          <span class="hidden sm:inline">{{ step.order }}</span>
        </TabsTrigger>
      </TabsList>

      <TabsContent
        v-for="step in steps"
        :key="step.id"
        :value="step.id"
        class="mt-6"
      >
        <slot :name="step.id" :step="step" :next-step="nextStep" :prev-step="prevStep" />
      </TabsContent>
    </Tabs>
  </div>
</template>