<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import BrandModelFields from '@/Components/BrandModelFields.vue';
import Input from '@/Components/ui/input/Input.vue';
import Label from '@/Components/ui/label/Label.vue';
import Button from '@/Components/ui/button/Button.vue';
import Dialog from '@/Components/ui/dialog/Dialog.vue';
import DialogContent from '@/Components/ui/dialog/DialogContent.vue';
import DialogHeader from '@/Components/ui/dialog/DialogHeader.vue';
import DialogTitle from '@/Components/ui/dialog/DialogTitle.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select';
import { Camera, RefreshCw, Scan } from 'lucide-vue-next';

interface Garage {
    id: number;
    name: string;
}

interface VersionOption {
    id: number;
    name: string;
}

const props = withDefaults(defineProps<{
    modelValue: ReturnType<typeof useForm>;
    garages?: Garage[];
}>(), {
    garages: () => [],
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: typeof props.modelValue): void;
}>();

const form = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const fuelOptions = [
    { value: 'gasolina', label: 'Gasolina' },
    { value: 'diesel', label: 'Diésel' },
    { value: 'hibrido', label: 'Híbrido' },
    { value: 'electrico', label: 'Eléctrico' },
    { value: 'glp', label: 'GLP' },
];

const versions = ref<VersionOption[]>([]);
const vinDecoded = ref(false);
const vinDecoding = ref(false);
const vinError = ref('');
const isScanning = ref(false);
const showScanDialog = ref(false);
const scannedImage = ref<File | null>(null);
const previewUrl = computed(() =>
    scannedImage.value ? window.URL.createObjectURL(scannedImage.value) : null
);

const maxYear = new Date().getFullYear() + 1;
const vinNotFoundMessage = 'No hemos encontrado ese bastidor; rellena los datos a mano';

const loadVersions = async (brand: string, model: string) => {
    if (!brand.trim() || !model.trim()) {
        versions.value = [];
        return;
    }

    try {
        const response = await fetch(
            `/api/vehicles/versions/${encodeURIComponent(brand.trim())}/${encodeURIComponent(model.trim())}`,
            { credentials: 'include', headers: { Accept: 'application/json' } }
        );
        versions.value = response.ok ? await response.json() : [];
    } catch {
        versions.value = [];
    }
};

watch(
    [() => form.value.brand, () => form.value.model],
    ([brand, model]) => loadVersions(brand ?? '', model ?? ''),
    { immediate: true }
);

const applyExtractedData = (extracted: Record<string, unknown>) => {
    const fieldMap: Record<string, string> = {
        brand: 'brand',
        model: 'model',
        year: 'year',
        registration_date: 'registration_date',
        mileage_km: 'current_km',
        fuel_type: 'fuel_type',
        power_hp: 'power_hp',
        gearbox: 'transmission',
        co2_emissions: 'emissions_co2',
    };

    Object.entries(fieldMap).forEach(([sourceKey, targetKey]) => {
        const value = extracted[sourceKey];
        if (value === null || value === undefined) return;

        if (targetKey === 'year') {
            const year = Number.parseInt(String(value).slice(0, 4), 10);
            if (!Number.isNaN(year)) form.value.year = year;
            return;
        }

        (form.value as unknown as Record<string, unknown>)[targetKey] = value;
    });
};

const handleScan = async () => {
    if (!scannedImage.value) return;

    isScanning.value = true;
    const formData = new FormData();
    formData.append('document', scannedImage.value);

    try {
        const response = await fetch(route('vehicle.documents.ocr.store'), {
            method: 'POST',
            body: formData,
            credentials: 'include',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
        });
        const data = await response.json();

        if (response.ok && data.extracted_data) {
            applyExtractedData(data.extracted_data);
        }
    } catch {
        // El escáner es opcional: si falla, el usuario rellena los datos a mano.
    } finally {
        isScanning.value = false;
        showScanDialog.value = false;
    }
};

const onImageSelect = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files?.[0]) {
        scannedImage.value = target.files[0];
        showScanDialog.value = true;
    }
};

const decodeVin = async () => {
    if (!form.value.vin || form.value.vin.length !== 17) return;

    vinDecoding.value = true;
    vinError.value = '';
    vinDecoded.value = false;

    try {
        const response = await fetch(`/api/vehicles/decode-vin/${encodeURIComponent(form.value.vin)}`, {
            credentials: 'include',
            headers: { Accept: 'application/json' },
        });
        const data = response.ok ? await response.json() : null;

        if (!data?.brand) {
            vinError.value = vinNotFoundMessage;
            return;
        }

        form.value.brand = data.brand;
        if (data.model != null) form.value.model = data.model;
        if (data.year != null) form.value.year = data.year;
        if (data.engine_cc != null) form.value.engine_cc = data.engine_cc;
        if (data.power_hp != null) form.value.power_hp = data.power_hp;
        if (data.transmission != null) form.value.transmission = data.transmission;
        if (data.drive != null) form.value.drive = data.drive;
        if (data.doors != null) form.value.doors = data.doors;
        if (data.seats != null) form.value.seats = data.seats;
        vinDecoded.value = true;
    } catch {
        vinError.value = vinNotFoundMessage;
    } finally {
        vinDecoding.value = false;
    }
};
</script>

<template>
  <div class="space-y-6">
    <div class="space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-lg font-semibold text-foreground">Información del vehículo</h3>
          <p class="text-sm text-muted-foreground">
            Introduce los datos básicos de tu vehículo. Si tienes el número de bastidor, podemos autocompletar muchos campos.
          </p>
        </div>
        <Button
          type="button"
          variant="outline"
          size="sm"
          class="border-accent text-accent hover:bg-accent/10"
          @click="showScanDialog = true"
        >
          <Scan class="w-4 h-4 mr-2" />
          Escanear
        </Button>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div v-if="garages.length > 1" class="space-y-2 md:col-span-2">
        <Label for="garage_id">Garaje *</Label>
        <Select v-model="form.garage_id">
          <SelectTrigger :class="{ 'border-destructive': form.errors.garage_id }">
            <SelectValue placeholder="Selecciona un garaje" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem v-for="garage in garages" :key="garage.id" :value="garage.id">
              {{ garage.name }}
            </SelectItem>
          </SelectContent>
        </Select>
        <p v-if="form.errors.garage_id" class="text-sm text-destructive">
          {{ form.errors.garage_id }}
        </p>
      </div>

      <div class="space-y-2">
        <Label for="plate">Matrícula *</Label>
        <Input
          id="plate"
          v-model="form.plate"
          placeholder="1234 ABC"
          :class="{ 'border-destructive': form.errors.plate }"
        />
        <p v-if="form.errors.plate" class="text-sm text-destructive">
          {{ form.errors.plate }}
        </p>
      </div>

      <div class="space-y-2">
        <Label for="vin">Número de bastidor (VIN)</Label>
        <div class="flex gap-2">
          <Input
            id="vin"
            v-model="form.vin"
            placeholder="WBA12345678901234"
            maxlength="17"
            :class="{ 'border-destructive': form.errors.vin }"
            @blur="decodeVin"
          />
          <Button
            variant="outline"
            size="icon"
            :disabled="!form.vin || form.vin.length !== 17 || vinDecoding"
            class="border-accent text-accent hover:bg-accent/10"
            @click="decodeVin"
          >
            <RefreshCw :class="{ 'animate-spin': vinDecoding }" class="h-4 w-4" />
          </Button>
        </div>
        <p v-if="form.errors.vin" class="text-sm text-destructive">
          {{ form.errors.vin }}
        </p>
        <p v-if="vinError" class="text-sm text-destructive">
          {{ vinError }}
        </p>
        <p v-if="vinDecoded" class="text-sm text-primary">
          ✓ VIN decodificado correctamente
        </p>
      </div>

      <BrandModelFields
        class="md:col-span-2"
        v-model:brand="form.brand"
        v-model:model="form.model"
        :errors="form.errors"
      />

      <div class="space-y-2">
        <Label for="generation">Generación</Label>
        <Input
          id="generation"
          v-model="form.generation"
          placeholder="Opcional"
        />
      </div>

      <div class="space-y-2">
        <Label for="commercial_name">Nombre Comercial / Acabado</Label>
        <Input
          id="commercial_name"
          v-model="form.commercial_name"
          list="commercial-name-versions"
          placeholder="Ej: Trendline, GT Sport, 1.9 TDI 4P 5V"
        />
        <datalist id="commercial-name-versions">
          <option v-for="version in versions" :key="version.id" :value="version.name" />
        </datalist>
      </div>

      <div class="space-y-2">
        <Label for="year">Año de fabricación *</Label>
        <Input
          id="year"
          v-model.number="form.year"
          type="number"
          :min="1900"
          :max="maxYear"
          :class="{ 'border-destructive': form.errors.year }"
        />
        <p v-if="form.errors.year" class="text-sm text-destructive">
          {{ form.errors.year }}
        </p>
      </div>

      <div class="space-y-2">
        <Label for="fuel_type">Combustible *</Label>
        <Select v-model="form.fuel_type">
          <SelectTrigger :class="{ 'border-destructive': form.errors.fuel_type }">
            <SelectValue placeholder="Selecciona combustible" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem v-for="option in fuelOptions" :key="option.value" :value="option.value">
              {{ option.label }}
            </SelectItem>
          </SelectContent>
        </Select>
        <p v-if="form.errors.fuel_type" class="text-sm text-destructive">
          {{ form.errors.fuel_type }}
        </p>
      </div>

      <div class="space-y-2">
        <Label for="color">Color</Label>
        <Input
          id="color"
          v-model="form.color"
          placeholder="Ej: Rojo metálico"
        />
      </div>
    </div>
  </div>

  <Dialog v-model:open="showScanDialog">
    <DialogContent class="max-w-md">
      <DialogHeader>
        <DialogTitle>Escanear ficha técnica</DialogTitle>
      </DialogHeader>
      <div class="space-y-4">
        <p class="text-sm text-muted-foreground">
          Sube una foto del permiso de circulación o la ficha técnica para extraer los datos automáticamente.
        </p>
        <div v-if="previewUrl" class="mb-4 flex justify-center">
          <img :src="previewUrl" alt="Vista previa" class="max-h-48 w-auto rounded-lg border object-contain" />
        </div>
        <div class="border-2 border-dashed rounded-lg p-6 text-center">
          <Input
            type="file"
            accept="image/*"
            capture="environment"
            @change="onImageSelect"
            class="hidden"
            id="scan-document"
          />
          <Label for="scan-document" class="cursor-pointer">
            <Camera class="w-8 h-8 mx-auto mb-2" />
            <span>{{ scannedImage ? 'Cambiar imagen' : 'Seleccionar imagen' }}</span>
          </Label>
        </div>
        <Button @click="handleScan" :disabled="isScanning || !scannedImage" class="w-full">
          {{ isScanning ? 'Escaneando...' : 'Procesar imagen' }}
        </Button>
      </div>
    </DialogContent>
  </Dialog>
</template>
