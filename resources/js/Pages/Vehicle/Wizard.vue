<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import type { WizardStep } from '@/Components/Wizard.vue';
import Wizard from '@/Components/Wizard.vue';
import BasicData from './WizardSteps/BasicData.vue';
import TechnicalSpecs from './WizardSteps/TechnicalSpecs.vue';
import Photos from './WizardSteps/Photos.vue';
import Documents from './WizardSteps/Documents.vue';
import PurchaseInfo from './WizardSteps/PurchaseInfo.vue';
import Review from './WizardSteps/Review.vue';

const wizardRef = ref()

const wizardSteps: WizardStep[] = [
  { id: 'basic_data', label: '1. Datos básicos', order: 1, icon: 'Car' },
  { id: 'technical_specs', label: '2. Ficha técnica', order: 2, icon: 'Settings' },
  { id: 'photos', label: '3. Fotos', order: 3, icon: 'Image' },
  { id: 'documents', label: '4. Documentos', order: 4, icon: 'FileText' },
  { id: 'purchase_info', label: '5. Datos de compra', order: 5, icon: 'ShoppingBag' },
  { id: 'review', label: '6. Revisar y crear', order: 6, icon: 'CheckCircle2' },
];

const form = useForm({
    garage_id: 1,
    plate: '',
    brand: '',
    model: '',
    generation: '',
    commercial_name: '',
    year: new Date().getFullYear(),
    vin: '',
    registration_date: null,
    color: '',
    engine_cc: null,
    power_hp: null,
    torque_nm: null,
    transmission: null,
    drive: null,
    doors: null,
    seats: null,
    current_km: 0,
    purchase_date: null,
    purchase_price: null,
    photo: null,
    eco_label: null,
    emissions_co2: null,
    official_consumption: null,
});

const submit = () => {
    const formData = new FormData();

    Object.keys(form).forEach(key => {
        const value = form[key];
        if (key === 'photo' && value instanceof File) {
            formData.append('photo', value);
        } else if (value !== null && value !== undefined) {
            formData.append(key, value);
        }
    });

    form.post(route('vehicles.store'), {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            wizardRef.value?.goToStep(wizardSteps[0].id);
        },
    });
};

const loadIcons = async () => {
  const { Car, Settings, Image, FileText, ShoppingBag, CheckCircle2 } = await import('lucide-vue-next')
  wizardSteps.forEach(step => {
    const icons = { Car, Settings, Image, FileText, ShoppingBag, CheckCircle2 }
    step.icon = icons[step.icon as keyof typeof icons] || Car
  })
}

loadIcons()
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

        <template #documents="{ nextStep, prevStep }">
          <Documents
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
