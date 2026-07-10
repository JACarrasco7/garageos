<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Tabs, TabsContent } from '@/Components/ui/tabs'
import { Button } from '@/Components/ui/button'
import { ArrowLeft, ArrowRight } from 'lucide-vue-next'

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
  progressColor: 'bg-gradient-to-r from-primary to-accent'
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

const isFirstStep = computed(() => activeTab.value === props.steps[0]?.id)
const isLastStep = computed(() => activeTab.value === props.steps[props.steps.length - 1]?.id)

defineExpose({
  nextStep,
  prevStep,
  goToStep,
  currentStep: computed(() => activeTab.value),
  isFirstStep,
  isLastStep,
})

const getStepIcon = (step: WizardStep) => step.icon

watch(() => props.initialStep, (newStep) => {
  if (newStep && newStep !== activeTab.value) {
    activeTab.value = newStep
  }
})
</script>

<template>
  <div class="space-y-5">
    <!-- Stepper Horizontal -->
    <div v-if="showProgress" class="glass-panel-card px-4 py-3">
      <!-- Progress Info -->
      <div class="flex items-center justify-between mb-3">
        <div class="flex items-center gap-2 w-full">
          <div class="h-1.5 w-full bg-border rounded-full overflow-hidden">
            <div
              class="h-full rounded-full transition-all duration-700 ease-out borde"
              :class="progressColor"
              :style="{ width: `${progressPercentage}%` }"
            />
          </div>
          <span class="text-[11px] font-medium text-muted-foreground">{{ progressPercentage }}%</span>
        </div>
        <!-- <span class="text-[11px] text-muted-foreground">
          {{ currentStepData?.order ?? 1 }}/{{ steps.length }}
        </span> -->
      </div>

      <!-- Steps -->
      <div class="flex items-start justify-between">
        <div
          v-for="(step, index) in steps"
          :key="step.id"
          class="flex flex-col items-center flex-1 relative"
        >
          <div
            v-if="index < steps.length - 1"
            class="absolute top-3.5 left-[calc(50%+16px)] right-[calc(50%+16px)] h-px z-0"
            :class="isStepCompleted(step.id) ? 'bg-primary' : 'bg-border'"
          />
          <button
            :disabled="!isStepActive(step.order) || step.disabled"
            class="relative z-10 flex flex-col items-center gap-1 group cursor-pointer"
            @click="allowStepNavigation && isStepActive(step.order) ? goToStep(step.id) : null"
          >
            <div
              class="flex items-center justify-center w-7 h-7 rounded-full border transition-all duration-300"
              :class="[
                isStepCompleted(step.id)
                  ? 'bg-primary border-primary text-primary-foreground'
                  : activeTab === step.id
                    ? 'border-accent bg-accent/10 text-accent'
                    : isStepActive(step.order)
                      ? 'border-border bg-card text-muted-foreground'
                      : 'border-border bg-muted text-muted-foreground/30 cursor-not-allowed'
              ]"
            >
              <component :is="getStepIcon(step)" class="h-3.5 w-3.5" />
            </div>
            <span
              class="text-[12.5px] leading-tight text-center max-w-[72px] transition-colors"
              :class="[
                isStepCompleted(step.id)
                  ? 'text-primary font-medium'
                  : activeTab === step.id
                    ? 'text-accent font-semibold'
                    : isStepActive(step.order)
                      ? 'text-muted-foreground'
                      : 'text-muted-foreground/30'
              ]"
            >
              {{ step.label.replace(/^\d+\.\s*/, '') }}
            </span>
          </button>
        </div>
      </div>
    </div>

    <!-- Step Content -->
    <Tabs v-model="activeTab" class="w-full">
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

    <!-- Navigation Buttons -->
    <div class="flex items-center justify-between pt-2">
      <Button
        v-if="activeTab !== steps[0]?.id"
        variant="outline"
        size="sm"
        class="gap-1.5"
        @click="prevStep"
      >
        <ArrowLeft class="h-3.5 w-3.5" />
        Anterior
      </Button>
      <div v-else />

      <Button
        v-if="activeTab !== steps[steps.length - 1]?.id"
        variant="default"
        size="sm"
        class="gap-1.5"
        @click="nextStep"
      >
        Siguiente
        <ArrowRight class="h-3.5 w-3.5" />
      </Button>
    </div>
  </div>
</template>
