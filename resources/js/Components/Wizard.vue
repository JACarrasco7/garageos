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
    <div v-if="showProgress" class="bg-card rounded-lg p-6 border shadow-sm">
      <div class="flex items-center gap-4 mb-6">
        <div class="h-2 flex-1 bg-muted rounded-full overflow-hidden">
          <div
            class="h-full bg-gradient-to-r transition-all duration-500 ease-out"
            :class="progressColor"
            :style="{ width: `${progressPercentage}%` }"
          />
        </div>
        <div class="text-right whitespace-nowrap">
          <p class="text-xs text-muted-foreground">Progreso</p>
          <p class="text-lg font-bold">{{ progressPercentage }}%</p>
        </div>
      </div>

      <!-- Step Badges -->
      <div class="flex flex-wrap gap-2">
        <Badge
          v-for="step in steps"
          :key="step.id"
          :class="[
            'cursor-pointer transition-all px-4 py-2 gap-2',
            isStepCompleted(step.id)
              ? 'bg-green-600 hover:bg-green-700 text-white'
              : activeTab === step.id
                ? 'bg-blue-600 text-white shadow-lg shadow-blue-200 dark:shadow-blue-800'
                : isStepActive(step.order)
                  ? 'bg-muted hover:bg-muted/80 text-foreground border'
                  : 'opacity-40 bg-muted text-muted-foreground cursor-not-allowed'
          ]"
          @click="allowStepNavigation && isStepActive(step.order) ? goToStep(step.id) : null"
        >
          <component :is="getStepIcon(step)" class="h-3.5 w-3.5" />
          {{ step.label }}
        </Badge>
      </div>
    </div>

    <!-- Wizard Steps -->
    <Tabs v-model="activeTab" class="w-full">
      <!-- Tabs List -->
      <TabsList class="grid w-full mb-6" :class="`grid-cols-${steps.length}`">
        <TabsTrigger
          v-for="step in steps"
          :key="step.id"
          :value="step.id"
          :disabled="!isStepActive(step.order) || step.disabled"
          class="flex flex-col items-center gap-1.5 py-3 text-xs data-[state=active]:bg-blue-600 data-[state=active]:text-white"
        >
          <div class="flex items-center justify-center h-6 w-6 rounded-full border-2"
               :class="[
                 isStepCompleted(step.id)
                   ? 'border-green-600 bg-green-600 text-white'
                   : activeTab === step.id
                     ? 'border-blue-600 bg-blue-600 text-white'
                     : isStepActive(step.order)
                       ? 'border-border bg-background'
                       : 'border-muted bg-muted text-muted-foreground'
               ]">
            <component :is="getStepIcon(step)" class="h-3 w-3" />
          </div>
          <span class="hidden sm:inline font-medium">{{ step.order }}</span>
        </TabsTrigger>
      </TabsList>

      <!-- Tabs Content -->
      <TabsContent
        v-for="step in steps"
        :key="step.id"
        :value="step.id"
        class="mt-0 focus:outline-none focus:ring-0"
      >
        <div class="animate-in fade-in duration-300">
          <slot :name="step.id" :step="step" :next-step="nextStep" :prev-step="prevStep" />
        </div>
      </TabsContent>
    </Tabs>
  </div>
</template>