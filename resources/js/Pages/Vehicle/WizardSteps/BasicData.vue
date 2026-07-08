<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Input from '@/Components/ui/input/Input.vue';
import Label from '@/Components/ui/label/Label.vue';
import Select from '@/Components/ui/select/Select.vue';
import SelectTrigger from '@/Components/ui/select/SelectTrigger.vue';
import SelectValue from '@/Components/ui/select/SelectValue.vue';
import SelectContent from '@/Components/ui/select/SelectContent.vue';
import SelectItem from '@/Components/ui/select/SelectItem.vue';
import Button from '@/Components/ui/button/Button.vue';
import Dialog from '@/Components/ui/dialog/Dialog.vue';
import DialogContent from '@/Components/ui/dialog/DialogContent.vue';
import DialogHeader from '@/Components/ui/dialog/DialogHeader.vue';
import DialogTitle from '@/Components/ui/dialog/DialogTitle.vue';
import { Loader2, RefreshCw, Camera, Scan } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

const props = defineProps<{
    modelValue: ReturnType<typeof useForm>;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: typeof props.modelValue): void;
}>();

const form = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const brands = ref<Array<{ id: number; name: string }>>([]);
const models = ref<Array<{ id: number; name: string }>>([]);
const loadingBrands = ref(false);
const loadingModels = ref(false);
const vinDecoded = ref(false);
const isScanning = ref(false);
const showScanDialog = ref(false);
const scannedImage = ref<File | null>(null);
const previewUrl = computed(() =>
    scannedImage.value ? window.URL.createObjectURL(scannedImage.value) : null
);

const handleScan = async () => {
    isScanning.value = true;
    const formData = new FormData();
    if (!scannedImage.value) {
        console.log('❌ No hay imagen para escanear');
        isScanning.value = false;
        return;
    }
    formData.append('document', scannedImage.value);
    console.log('📤 Enviando imagen:', scannedImage.value.name, scannedImage.value.size);

    try {
        const response = await fetch(route('vehicle.documents.ocr.store'), {
            method: 'POST',
            body: formData,
            credentials: 'include',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
        });
        console.log('📥 Respuesta status:', response.status);
        const data = await response.json();
        console.log('📦 Datos OCR:', data);

        if (data.extracted_data) {
            const mapping: Record<string, string> = {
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
            Object.keys(mapping).forEach(key => {
                if (data.extracted_data[key] !== null) {
                    const targetKey = mapping[key];
                    (form.value as any)[targetKey] = data.extracted_data[key];
                    console.log(`✅ ${targetKey} = ${data.extracted_data[key]}`);
                }
            });
        } else {
            console.log('⚠️ Sin datos extraídos');
        }
    } catch (error) {
        console.error('❌ Error escaneo:', error);
    } finally {
        isScanning.value = false;
        showScanDialog.value = false;
    }
};

const onImageSelect = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files?.[0]) {
        scannedImage.value = target.files[0];
        console.log('📸 Imagen seleccionada:', target.files[0].name, target.files[0].size);
        showScanDialog.value = true;
    }
};

const fetchBrands = async () => {
    loadingBrands.value = true;
    try {
        const response = await fetch('/api/vehicles/brands', {
            credentials: 'include',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
        });
        console.log('🏭 Marcas status:', response.status);
        if (!response.ok) {
            console.log('⚠️ Error marcas:', response.status, response.statusText);
        }
        brands.value = await response.json();
        console.log('🏭 Marcas cargadas:', brands.value.length);
    } catch (error) {
        console.error('❌ Error marcas:', error);
    } finally {
        loadingBrands.value = false;
    }
};

const fetchModels = async () => {
    if (!form.value.brand || !form.value.year) return;

    loadingModels.value = true;
    try {
        const response = await fetch(`/api/vehicles/models/${form.value.brand}/${form.value.year}`, {
            credentials: 'include',
        });
        console.log('🚗 Modelos status:', response.status);
        models.value = await response.json();
        console.log('🚗 Modelos cargados:', models.value.length);
    } catch (error) {
        console.error('❌ Error modelos:', error);
    } finally {
        loadingModels.value = false;
    }
};

const decodeVin = async () => {
    if (!form.value.vin || form.value.vin.length !== 17) return;

    console.log('🔍 Decodificando VIN:', form.value.vin);
    try {
        const response = await fetch(`/api/vehicles/decode-vin/${form.value.vin}`, {
            credentials: 'include',
        });
        console.log('📥 VIN response status:', response.status);
        const data = await response.json();
        console.log('📦 VIN decoded:', data);

        if (data?.error || !data?.brand) {
            console.log('⚠️ VIN sin datos válidos');
            return;
        }

        // Normalizar marca: "VOLKSWAGEN" → "Volkswagen"
        const vinBrand = data.brand || '';
        const matched = brands.value.find(b => b.name.toUpperCase() === vinBrand.toUpperCase());
        form.value.brand = matched ? matched.name : vinBrand.charAt(0).toUpperCase() + vinBrand.slice(1).toLowerCase();

        form.value.model = data.model || '';
        form.value.year = data.year || new Date().getFullYear();
        form.value.engine_cc = data.engine_cc || null;
        form.value.power_hp = data.power_hp || null;
        form.value.transmission = data.transmission || null;
        form.value.drive = data.drive || null;
        form.value.doors = data.doors || null;
        form.value.seats = data.seats || null;
        vinDecoded.value = true;
        console.log('✅ Form actualizado:', form.value.brand, form.value.model, form.value.year);

        await fetchModels();
        console.log('🚗 Modelos disponibles:', models.value.length);

        // Si el modelo vino vacío o no está en la lista, usar el primero
        const modelInList = models.value.some(m => m.name === form.value.model);
        if ((!form.value.model || !modelInList) && models.value.length > 0) {
            form.value.model = models.value[0].name;
            console.log('✅ Modelo asignado:', form.value.model);
        }

        if (data.brand && form.value.model && data.year) {
            try {
                const spanishResponse = await fetch(`/api/vehicles/spanish-specs/${data.brand}/${data.model}/${data.year}`, {
                    credentials: 'include',
                });
                const spanishData = await spanishResponse.json();
                console.log('🇪🇸 Spanish specs:', spanishData);
                if (spanishData) {
                    form.value.emissions_co2 = spanishData.emissions_co2 || null;
                    form.value.official_consumption = spanishData.official_consumption || null;
                    form.value.eco_label = spanishData.eco_label || null;
                }
            } catch { console.log('⚠️ Spanish specs no disponible'); }
        }
    } catch { console.log('❌ Error VIN decode (catch)'); }
};

watch(() => form.value.brand, fetchModels);
watch(() => form.value.year, fetchModels);

fetchBrands();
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
            :disabled="!form.vin || form.vin.length !== 17 || loadingModels"
            class="border-accent text-accent hover:bg-accent/10"
            @click="decodeVin"
          >
            <RefreshCw :class="{ 'animate-spin': loadingModels }" class="h-4 w-4" />
          </Button>
        </div>
        <p v-if="form.errors.vin" class="text-sm text-destructive">
          {{ form.errors.vin }}
        </p>
        <p v-if="vinDecoded" class="text-sm text-primary">
          ✓ VIN decodificado correctamente
        </p>
      </div>

      <div class="space-y-2">
        <Label for="brand">Marca *</Label>
        <Select v-model="form.brand" :disabled="loadingBrands">
          <SelectTrigger :class="{ 'border-destructive': form.errors.brand }">
            <SelectValue placeholder="Selecciona marca" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="custom">Otra (especificar abajo)</SelectItem>
            <SelectItem
              v-for="brand in brands"
              :key="brand.id"
              :value="brand.name"
            >
              {{ brand.name }}
            </SelectItem>
          </SelectContent>
        </Select>
        <p v-if="form.errors.brand" class="text-sm text-destructive">
          {{ form.errors.brand }}
        </p>
      </div>

      <div v-if="form.brand === 'custom'" class="space-y-2">
        <Label for="brand-custom">Marca (personalizada)</Label>
        <Input
          id="brand-custom"
          v-model="form.brand"
          placeholder="Ej: Toyota"
        />
      </div>

      <div class="space-y-2">
        <Label for="model">Modelo *</Label>
        <Select v-model="form.model" :disabled="!form.brand || loadingModels">
          <SelectTrigger :class="{ 'border-destructive': form.errors.model }">
            <SelectValue placeholder="Selecciona modelo" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="custom">Otro (especificar abajo)</SelectItem>
            <SelectItem
              v-for="model in models"
              :key="model.id"
              :value="model.name"
            >
              {{ model.name }}
            </SelectItem>
          </SelectContent>
        </Select>
        <p v-if="form.errors.model" class="text-sm text-destructive">
          {{ form.errors.model }}
        </p>
      </div>

      <div v-if="form.model === 'custom'" class="space-y-2">
        <Label for="model-custom">Modelo (personalizado)</Label>
        <Input
          id="model-custom"
          v-model="form.model"
          placeholder="Ej: Corolla"
        />
      </div>

      <div class="space-y-2">
        <Label for="year">Año *</Label>
        <Select v-model="form.year">
          <SelectTrigger :class="{ 'border-destructive': form.errors.year }">
            <SelectValue placeholder="Selecciona año" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem
              v-for="year in Array.from({ length: 30 }, (_, i) => new Date().getFullYear() - i)"
              :key="year"
              :value="year"
            >
              {{ year }}
            </SelectItem>
          </SelectContent>
        </Select>
        <p v-if="form.errors.year" class="text-sm text-destructive">
          {{ form.errors.year }}
        </p>
      </div>

      <div class="space-y-2">
        <Label for="registration_date">Fecha de matriculación</Label>
        <Input
          id="registration_date"
          v-model="form.registration_date"
          type="date"
          :class="{ 'border-destructive': form.errors.registration_date }"
        />
        <p v-if="form.errors.registration_date" class="text-sm text-destructive">
          {{ form.errors.registration_date }}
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
