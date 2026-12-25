<script setup lang="ts">
import { ref } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import type { WizardStep } from '@/Components/Wizard.vue';
import Wizard from '@/Components/Wizard.vue';
import BasicData from './WizardSteps/BasicData.vue';
import TechnicalSpecs from './WizardSteps/TechnicalSpecs.vue';
import Photos from './WizardSteps/Photos.vue';
import PurchaseInfo from './WizardSteps/PurchaseInfo.vue';
import Review from './WizardSteps/Review.vue';

interface Garage {
  id: number;
  name: string;
}

const props = defineProps<{
  garages: Garage[];
}>();

const wizardRef = ref();

const wizardSteps: WizardStep[] = [
  { id: 'basic_data', label: '1. Datos básicos', order: 1, icon: 'Car' },
  { id: 'technical_specs', label: '2. Ficha técnica', order: 2, icon: 'Settings' },
  { id: 'photos', label: '3. Fotos', order: 3, icon: 'Image' },
  { id: 'purchase_info', label: '4. Datos de compra', order: 4, icon: 'ShoppingBag' },
  { id: 'review', label: '5. Revisar y crear', order: 5, icon: 'CheckCircle2' },
];

const fieldsByStep: Array<{ step: string; fields: string[] }> = [
  {
    step: 'basic_data',
    fields: ['garage_id', 'plate', 'vin', 'brand', 'model', 'generation', 'commercial_name', 'year', 'fuel_type', 'color'],
  },
  {
    step: 'technical_specs',
    fields: [
      'specs', 'technical_variant', 'engine_cc', 'power_hp', 'torque_nm', 'transmission',
      'drive', 'doors', 'seats', 'registration_date', 'eco_label', 'emissions_co2',
      'official_consumption', 'current_km',
    ],
  },
  { step: 'photos', fields: ['photo'] },
  { step: 'purchase_info', fields: ['purchase_date', 'purchase_price'] },
];

const form = useForm({
    garage_id: (props.garages[0]?.id ?? null) as number | null,
    plate: '',
    brand: '',
    model: '',
    generation: '',
    commercial_name: '',
    year: new Date().getFullYear(),
    vin: '',
    registration_date: null as string | null,
    color: '',
    fuel_type: null as string | null,
    technical_variant: null as string | null,
    engine_cc: null as number | null,
    power_hp: null as number | null,
    torque_nm: null as number | null,
    transmission: null as string | null,
    drive: null as string | null,
    doors: null as number | null,
    seats: null as number | null,
    current_km: 0,
    purchase_date: null as string | null,
    purchase_price: null as number | null,
    photo: null as File | null,
    eco_label: null as string | null,
    emissions_co2: null as number | null,
    official_consumption: null as number | null,
});

const firstStepWithErrors = (errors: Record<string, string>): string | null => {
    const failedFields = Object.keys(errors).map(key => key.replace(/^specs\./, ''));
    return fieldsByStep.find(({ fields }) => fields.some(field => failedFields.includes(field)))?.step ?? null;
};

const submit = () => {
    form.post(route('vehicles.store'), {
        forceFormData: true,
        onError: (errors) => {
            const failedStep = firstStepWithErrors(errors);
            if (failedStep) wizardRef.value?.goToStep(failedStep);
        },
    });
};

const loadIcons = async () => {
  const { Car, Settings, Image, ShoppingBag, CheckCircle2 } = await import('lucide-vue-next');
  const icons = { Car, Settings, Image, ShoppingBag, CheckCircle2 };
  wizardSteps.forEach(step => {
    step.icon = icons[step.icon as keyof typeof icons] || Car;
  });
};

loadIcons();
</script>

<template>
  <Head title="Nuevo vehículo" />

  <WebLayout>
    <template #header>
      <div class="flex flex-col">
        <h1 class="text-lg font-semibold tracking-tight text-[#0F172A] dark:text-white whitespace-nowrap">
          Nuevo vehículo
        </h1>
        <p class="text-xs text-[#64748B] dark:text-slate-400">
          Completa los datos para añadir un nuevo vehículo a tu garaje
        </p>
      </div>
    </template>

    <template #header-actions>
      <div class="flex items-center gap-2">
        <Badge variant="outline" class="text-xs px-3 py-1.5 bg-white/60 dark:bg-white/5 border-slate-200 dark:border-white/10 text-[#64748B] dark:text-slate-400">
          {{ wizardRef?.currentStep ? wizardSteps.find(s => s.id === wizardRef.currentStep)?.order ?? 1 : 1 }}/{{ wizardSteps.length }} pasos
        </Badge>
      </div>
    </template>

    <div class="space-y-6 max-w-5xl mx-auto px-4">
      <!-- Wizard -->
      <Wizard
        ref="wizardRef"
        :steps="wizardSteps"
      >
        <template #basic_data="{ nextStep, prevStep }">
          <BasicData
            v-model="form"
            :garages="garages"
            @next="nextStep"
            @submit="submit"
          />
        </template>

        <template #technical_specs="{ nextStep, prevStep }">
          <TechnicalSpecs
            v-model="form"
            @next="nextStep"
            @submit="submit"
          />
        </template>

        <template #photos="{ nextStep, prevStep }">
          <Photos
            v-model="form"
            @next="nextStep"
            @submit="submit"
          />
        </template>

        <template #purchase_info="{ nextStep, prevStep }">
          <PurchaseInfo
            v-model="form"
            @next="nextStep"
            @submit="submit"
          />
        </template>

        <template #review="{ nextStep, prevStep }">
          <Review
            v-model="form"
            @next="nextStep"
            @submit="submit"
          />
        </template>
      </Wizard>
    </div>
  </WebLayout>
</template>
