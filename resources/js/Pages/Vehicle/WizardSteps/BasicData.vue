<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Input from '@/Components/ui/input/Input.vue';
import Label from '@/Components/ui/label/Label.vue';
import Button from '@/Components/ui/button/Button.vue';
import Dialog from '@/Components/ui/dialog/Dialog.vue';
import DialogContent from '@/Components/ui/dialog/DialogContent.vue';
import DialogHeader from '@/Components/ui/dialog/DialogHeader.vue';
import DialogTitle from '@/Components/ui/dialog/DialogTitle.vue';
import {
    Combobox,
    ComboboxAnchor,
    ComboboxEmpty,
    ComboboxGroup,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxList,
    ComboboxTrigger,
} from '@/Components/ui/combobox';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select';
import { Loader2, RefreshCw, Camera, Scan, Check, ChevronsUpDown } from 'lucide-vue-next';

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
const versions = ref<Array<{ id: number; name: string }>>([]);
const loadingBrands = ref(false);
const loadingModels = ref(false);
const loadingVersions = ref(false);
const vinDecoded = ref(false);
const isScanning = ref(false);
const showScanDialog = ref(false);
const scannedImage = ref<File | null>(null);
const previewUrl = computed(() =>
    scannedImage.value ? window.URL.createObjectURL(scannedImage.value) : null
);

const selectedBrand = ref(form.value.brand);
const selectedModel = ref(form.value.model);
const selectedGeneration = ref(form.value.generation);

watch(selectedBrand, (val) => { form.value.brand = val; });
watch(selectedModel, (val) => { form.value.model = val; });
watch(selectedGeneration, (val) => { form.value.generation = val; });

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
                year: 'manufacture_date',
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
                    const val = data.extracted_data[key];
                    if (targetKey === 'manufacture_date' && val) {
                        form.value.manufacture_date = val.length === 4 ? `${val}-01-01` : val;
                    } else {
                        (form.value as any)[targetKey] = val;
                    }
                    console.log(`✅ ${targetKey} = ${val}`);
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
    if (!selectedBrand.value) {
        models.value = [];
        versions.value = [];
        return;
    }

    loadingModels.value = true;
    try {
        const response = await fetch(`/api/vehicles/models/${selectedBrand.value}`, {
            credentials: 'include',
        });
        console.log('🚗 Modelos status:', response.status);
        models.value = await response.json();
        console.log('🚗 Modelos cargados:', models.value.length);
        versions.value = [];
        selectedModel.value = '';
        selectedGeneration.value = '';
    } catch (error) {
        console.error('❌ Error modelos:', error);
    } finally {
        loadingModels.value = false;
    }
};

const fetchVersions = async () => {
    if (!selectedBrand.value || !selectedModel.value) {
        versions.value = [];
        return;
    }

    loadingVersions.value = true;
    try {
        const response = await fetch(`/api/vehicles/versions/${selectedBrand.value}/${selectedModel.value}`, {
            credentials: 'include',
        });
        console.log('🚀 Versiones status:', response.status);
        versions.value = await response.json();
        console.log('🚀 Versiones cargadas:', versions.value.length);
    } catch (error) {
        console.error('❌ Error versiones:', error);
    } finally {
        loadingVersions.value = false;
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
        selectedBrand.value = matched ? matched.name : vinBrand.charAt(0).toUpperCase() + vinBrand.slice(1).toLowerCase();

        selectedModel.value = data.model || '';
        form.value.year = data.year || new Date().getFullYear();
        form.value.engine_cc = data.engine_cc || null;
        form.value.power_hp = data.power_hp || null;
        form.value.transmission = data.transmission || null;
        form.value.drive = data.drive || null;
        form.value.doors = data.doors || null;
        form.value.seats = data.seats || null;
        vinDecoded.value = true;
        console.log('✅ Form actualizado:', selectedBrand.value, selectedModel.value, form.value.year);

        await fetchModels();
        console.log('🚗 Modelos disponibles:', models.value.length);

        // Si el modelo vino vacío o no está en la lista, usar el primero
        const modelInList = models.value.some(m => m.name === selectedModel.value);
        if ((!selectedModel.value || !modelInList) && models.value.length > 0) {
            selectedModel.value = models.value[0].name;
            console.log('✅ Modelo asignado:', selectedModel.value);
        }

        if (data.brand && selectedModel.value && data.year) {
            try {
                const year = data.year;
                const spanishResponse = await fetch(`/api/vehicles/spanish-specs/${data.brand}/${selectedModel.value}/${year}`, {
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

watch(selectedBrand, fetchModels);
watch(selectedModel, fetchVersions);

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
        <Combobox v-model="selectedBrand">
          <ComboboxAnchor as-child>
            <ComboboxTrigger as-child>
              <Button
                variant="outline"
                role="combobox"
                :aria-expanded="loadingBrands"
                class="w-full justify-between"
                :class="{ 'border-destructive': form.errors.brand }"
              >
                {{ selectedBrand ?? 'Selecciona marca' }}
                <ChevronsUpDown class="opacity-50" />
              </Button>
            </ComboboxTrigger>
          </ComboboxAnchor>
          <ComboboxList class="w-full">
            <ComboboxInput placeholder="Buscar marca..." />
            <ComboboxEmpty>{{ loadingBrands ? 'Cargando...' : 'No se encontró marca' }}</ComboboxEmpty>
            <ComboboxGroup>
              <ComboboxItem
                v-for="brand in brands"
                :key="brand.id"
                :value="brand.name"
              >
                {{ brand.name }}
                <ComboboxItemIndicator>
                  <Check class="h-4 w-4" />
                </ComboboxItemIndicator>
              </ComboboxItem>
            </ComboboxGroup>
          </ComboboxList>
        </Combobox>
        <p v-if="form.errors.brand" class="text-sm text-destructive">
          {{ form.errors.brand }}
        </p>
      </div>

      <div class="space-y-2">
        <Label for="model">Modelo *</Label>
        <Combobox v-model="selectedModel" :disabled="!selectedBrand">
          <ComboboxAnchor as-child>
            <ComboboxTrigger as-child>
              <Button
                variant="outline"
                role="combobox"
                :aria-expanded="loadingModels"
                class="w-full justify-between"
                :class="{ 'border-destructive': form.errors.model }"
              >
                {{ selectedModel ?? 'Selecciona modelo' }}
                <ChevronsUpDown class="opacity-50" />
              </Button>
            </ComboboxTrigger>
          </ComboboxAnchor>
          <ComboboxList class="w-full">
            <ComboboxInput placeholder="Buscar modelo..." />
            <ComboboxEmpty>{{ loadingModels ? 'Cargando...' : !selectedBrand ? 'Selecciona marca primero' : 'No se encontró modelo' }}</ComboboxEmpty>
            <ComboboxGroup>
              <ComboboxItem
                v-for="model in models"
                :key="model.id"
                :value="model.name"
              >
                {{ model.name }}
                <ComboboxItemIndicator>
                  <Check class="h-4 w-4" />
                </ComboboxItemIndicator>
              </ComboboxItem>
            </ComboboxGroup>
          </ComboboxList>
        </Combobox>
        <p v-if="form.errors.model" class="text-sm text-destructive">
          {{ form.errors.model }}
        </p>
      </div>

      <div class="space-y-2">
        <Label for="generation">Generación *</Label>
        <Combobox v-model="selectedGeneration" :disabled="!selectedModel">
          <ComboboxAnchor as-child>
            <ComboboxTrigger as-child>
              <Button
                variant="outline"
                role="combobox"
                :aria-expanded="loadingVersions"
                class="w-full justify-between"
              >
                {{ selectedGeneration ?? 'Selecciona generación (opcional)' }}
                <ChevronsUpDown class="opacity-50" />
              </Button>
            </ComboboxTrigger>
          </ComboboxAnchor>
          <ComboboxList class="w-full">
            <ComboboxInput
              placeholder="Buscar generación..."
              @input="(e: any) => selectedGeneration = e.target.value"
            />
            <ComboboxEmpty>{{ loadingVersions ? 'Cargando...' : !selectedModel ? 'Selecciona modelo primero' : 'No se encontró generación' }}</ComboboxEmpty>
            <ComboboxGroup>
              <ComboboxItem
                v-for="version in versions"
                :key="version.id"
                :value="version.name"
              >
                {{ version.name }}
                <ComboboxItemIndicator>
                  <Check class="h-4 w-4" />
                </ComboboxItemIndicator>
              </ComboboxItem>
            </ComboboxGroup>
          </ComboboxList>
        </Combobox>
      </div>

      <div class="space-y-2">
        <Label for="commercial_name">Nombre Comercial / Acabado</Label>
        <Input
          id="commercial_name"
          v-model="form.commercial_name"
          placeholder="Ej: Trendline, GT Sport, 1.9 TDI 4P 5V"
        />
      </div>

      <div class="space-y-2">
        <Label for="year">Año de fabricación *</Label>
        <Select v-model="form.year">
          <SelectTrigger :class="{ 'border-destructive': form.errors.year }">
            <SelectValue placeholder="Selecciona año" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem
              v-for="year in Array.from({ length: 35 }, (_, i) => new Date().getFullYear() - i)"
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
