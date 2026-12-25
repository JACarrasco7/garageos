<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm, Head, router } from '@inertiajs/vue3';
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue';
import MobileHeader from '@/Components/mobile/MobileHeader.vue';
import MobileCard from '@/Components/mobile/MobileCard.vue';
import BrandModelFields from '@/Components/BrandModelFields.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { cn } from '@/lib/utils';
import { RefreshCw } from 'lucide-vue-next';

interface Garage {
  id: number;
  name: string;
}

const props = defineProps<{
  garages: Garage[];
}>();

const currentStep = ref(1);
const totalSteps = 4;
const vinDecoding = ref(false);
const vinDecodeError = ref('');
const fileInput = ref<HTMLInputElement | null>(null);

const steps = [
  { id: 1, title: 'Datos', icon: 'car' },
  { id: 2, title: 'Especificaciones', icon: 'settings' },
  { id: 3, title: 'Fotos', icon: 'image' },
  { id: 4, title: 'Revisar', icon: 'check' },
];

const form = useForm({
  garage_id: (props.garages[0]?.id ?? null) as number | null,
  plate: '',
  brand: '',
  model: '',
  year: new Date().getFullYear(),
  vin: '',
  registration_date: null,
  color: '',
  engine_cc: null,
  power_hp: null,
  torque_nm: null,
  transmission: null,
  fuel_type: 'gasolina',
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

const canGoNext = computed(() => currentStep.value < totalSteps);
const canGoBack = computed(() => currentStep.value > 1);

const nextStep = () => {
  if (canGoNext.value) currentStep.value++;
};

const prevStep = () => {
  if (canGoBack.value) currentStep.value--;
};

const fieldsByStep: Array<{ step: number; fields: string[] }> = [
  { step: 1, fields: ['garage_id', 'plate', 'vin', 'brand', 'model', 'year', 'current_km', 'color'] },
  {
    step: 2,
    fields: [
      'specs', 'technical_variant', 'engine_cc', 'power_hp', 'torque_nm', 'transmission',
      'fuel_type', 'drive', 'doors', 'seats', 'registration_date', 'eco_label',
      'emissions_co2', 'official_consumption',
    ],
  },
  { step: 3, fields: ['photo'] },
];

const firstStepWithErrors = (errors: Record<string, string>): number | null => {
  const failedFields = Object.keys(errors).map(key => key.replace(/^specs\./, ''));
  return fieldsByStep.find(({ fields }) => fields.some(field => failedFields.includes(field)))?.step ?? null;
};

const decodeVin = async () => {
  if (!form.vin || form.vin.length !== 17) return;

  vinDecoding.value = true;
  vinDecodeError.value = '';
  try {
    const response = await fetch(`/api/vehicles/decode-vin/${encodeURIComponent(form.vin)}`, {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    });
    const data = response.ok ? await response.json() : null;

    if (!data?.brand) {
      vinDecodeError.value = 'No hemos encontrado ese bastidor; rellena los datos a mano';
      return;
    }

    form.brand = data.brand;
    if (data.model != null) form.model = data.model;
    if (data.year != null) form.year = data.year;
    if (data.engine_cc != null) form.engine_cc = data.engine_cc;
    if (data.power_hp != null) form.power_hp = data.power_hp;
    if (data.transmission != null) form.transmission = data.transmission;
    if (data.drive != null) form.drive = data.drive;
    if (data.doors != null) form.doors = data.doors;
    if (data.seats != null) form.seats = data.seats;
  } catch {
    vinDecodeError.value = 'No hemos encontrado ese bastidor; rellena los datos a mano';
  } finally {
    vinDecoding.value = false;
  }
};

const submit = () => {
  form.post(route('vehicles.store'), {
    forceFormData: true,
    onError: (errors) => {
      const failedStep = firstStepWithErrors(errors);
      if (failedStep) currentStep.value = failedStep;
    },
  });
};
</script>

<template>
  <Head title="Añadir vehículo" />

  <AppMobileLayout>
    <MobileHeader title="Añadir vehículo" :show-back="true" @back="router.visit(route('mobile.vehicles.index'))" />

    <div class="pb-24">
      <!-- Progress -->
      <div class="px-4 py-3 bg-background border-b">
        <div class="flex items-center justify-between mb-2">
          <span class="text-sm text-muted-foreground">Paso {{ currentStep }}/{{ totalSteps }}</span>
          <span class="text-sm font-medium">{{ steps[currentStep - 1].title }}</span>
        </div>
        <div class="flex gap-1">
          <div
            v-for="step in steps"
            :key="step.id"
            :class="cn(
              'flex-1 h-1 rounded-full',
              step.id <= currentStep ? 'bg-primary' : 'bg-muted'
            )"
          />
        </div>
      </div>

      <!-- Steps -->
      <div class="p-4">
        <!-- Step 1: Basic Data -->
        <div v-show="currentStep === 1" class="space-y-4">
          <MobileCard class="p-4">
            <div class="space-y-4">
              <div>
                <Label for="plate">Matrícula</Label>
                <Input
                  id="plate"
                  v-model="form.plate"
                  placeholder="1234ABC"
                  required
                  :class="{ 'border-destructive': form.errors.plate }"
                />
                <p v-if="form.errors.plate" class="text-sm text-destructive">{{ form.errors.plate }}</p>
              </div>
              <div>
                <Label for="vin">VIN (opcional)</Label>
                <div class="flex gap-2">
                  <Input
                    id="vin"
                    v-model="form.vin"
                    placeholder="WAUZZZ..."
                    class="flex-1"
                    :class="{ 'border-destructive': form.errors.vin }"
                  />
                  <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="decodeVin"
                    :disabled="vinDecoding || form.vin.length !== 17"
                  >
                    <RefreshCw v-if="vinDecoding" class="h-4 w-4 animate-spin" />
                    <span v-else>Decodificar</span>
                  </Button>
                </div>
                <p v-if="form.errors.vin" class="text-sm text-destructive">{{ form.errors.vin }}</p>
                <p v-if="vinDecodeError" class="text-sm text-destructive">{{ vinDecodeError }}</p>
              </div>
              <BrandModelFields
                v-model:brand="form.brand"
                v-model:model="form.model"
                :errors="form.errors"
              />
              <div>
                <Label for="year">Año</Label>
                <Input
                  id="year"
                  v-model.number="form.year"
                  type="number"
                  :min="1900"
                  :max="new Date().getFullYear() + 1"
                  required
                  :class="{ 'border-destructive': form.errors.year }"
                />
                <p v-if="form.errors.year" class="text-sm text-destructive">{{ form.errors.year }}</p>
              </div>
              <div>
                <Label for="current_km">Km actuales</Label>
                <Input
                  id="current_km"
                  v-model.number="form.current_km"
                  type="number"
                  min="0"
                  required
                  :class="{ 'border-destructive': form.errors.current_km }"
                />
                <p v-if="form.errors.current_km" class="text-sm text-destructive">{{ form.errors.current_km }}</p>
              </div>
            </div>
          </MobileCard>
        </div>

        <!-- Step 2: Technical Specs -->
        <div v-show="currentStep === 2" class="space-y-4">
          <MobileCard class="p-4">
            <div class="space-y-4">
              <div>
                <Label for="engine_cc">Cilindrada (cc)</Label>
                <Input id="engine_cc" v-model.number="form.engine_cc" type="number" placeholder="2000" />
                <p v-if="form.errors.engine_cc || form.errors['specs.engine_cc']" class="text-sm text-destructive">
                  {{ form.errors.engine_cc || form.errors['specs.engine_cc'] }}
                </p>
              </div>
              <div>
                <Label for="power_hp">Potencia (CV)</Label>
                <Input id="power_hp" v-model.number="form.power_hp" type="number" placeholder="150" />
                <p v-if="form.errors.power_hp || form.errors['specs.power_hp']" class="text-sm text-destructive">
                  {{ form.errors.power_hp || form.errors['specs.power_hp'] }}
                </p>
              </div>
              <div>
                <Label for="fuel_type">Combustible</Label>
                <select v-model="form.fuel_type" class="w-full mt-1 px-3 py-2 border rounded-md bg-background">
                  <option value="gasolina">Gasolina</option>
                  <option value="diesel">Diésel</option>
                  <option value="hibrido">Híbrido</option>
                  <option value="electrico">Eléctrico</option>
                  <option value="glp">GLP</option>
                </select>
                <p v-if="form.errors.fuel_type" class="text-sm text-destructive">{{ form.errors.fuel_type }}</p>
              </div>
              <div v-if="form.emissions_co2 || form.eco_label">
                <Label>Emisiones CO2</Label>
                <p class="text-sm font-medium">{{ form.emissions_co2 }} g/km</p>
                <Label class="mt-2">Etiqueta ECO</Label>
                <p class="text-sm font-medium">{{ form.eco_label || '-' }}</p>
              </div>
            </div>
          </MobileCard>
        </div>

        <!-- Step 3: Photos -->
        <div v-show="currentStep === 3" class="space-y-4">
          <MobileCard class="p-4">
            <div class="space-y-4">
              <Label>Foto principal (opcional)</Label>
              <input
                type="file"
                accept="image/*"
                @change="e => form.photo = (e.target as HTMLInputElement).files?.[0]"
                class="hidden"
                ref="fileInput"
              />
              <Button type="button" variant="outline" @click="fileInput?.click()" class="w-full">
                Seleccionar foto
              </Button>
              <p v-if="form.photo" class="text-sm text-muted-foreground">
                {{ (form.photo as File).name }}
              </p>
              <p v-if="form.errors.photo" class="text-sm text-destructive">{{ form.errors.photo }}</p>
            </div>
          </MobileCard>
        </div>

        <!-- Step 4: Review -->
        <div v-show="currentStep === 4" class="space-y-4">
          <MobileCard class="p-4">
            <h3 class="font-semibold mb-3">Resumen</h3>
            <div class="space-y-2 text-sm">
              <div class="flex justify-between">
                <span class="text-muted-foreground">Matrícula</span>
                <span class="font-medium">{{ form.plate || '-' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-muted-foreground">Marca/Modelo</span>
                <span class="font-medium">{{ form.brand }} {{ form.model }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-muted-foreground">Año</span>
                <span class="font-medium">{{ form.year }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-muted-foreground">Km</span>
                <span class="font-medium">{{ form.current_km }}</span>
              </div>
            </div>
          </MobileCard>
        </div>
      </div>
    </div>

    <!-- Navigation -->
    <div class="fixed bottom-0 left-0 right-0 bg-background border-t p-4 safe-area-bottom">
      <div class="flex gap-2">
        <Button
          v-if="canGoBack"
          type="button"
          variant="outline"
          @click="prevStep"
          class="flex-1"
        >
          Atrás
        </Button>
        <Button
          v-if="canGoNext"
          type="button"
          @click="nextStep"
          class="flex-1"
        >
          Siguiente
        </Button>
        <Button
          v-if="!canGoNext"
          type="submit"
          @click="submit"
          class="flex-1"
          :disabled="form.processing"
        >
          Crear vehículo
        </Button>
      </div>
    </div>
  </AppMobileLayout>
</template>
