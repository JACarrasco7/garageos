<script setup lang="ts">
import { onMounted, ref, useId, watch } from 'vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';

interface BrandOption {
    id: number;
    name: string;
}

interface ModelOption {
    id: number;
    name: string;
}

const props = withDefaults(defineProps<{
    brand: string;
    model: string;
    errors?: { brand?: string; model?: string };
}>(), {
    errors: () => ({}),
});

const emit = defineEmits<{
    (e: 'update:brand', value: string): void;
    (e: 'update:model', value: string): void;
}>();

const uid = useId();
const brandInputId = `brand-${uid}`;
const modelInputId = `model-${uid}`;
const brandListId = `brand-options-${uid}`;
const modelListId = `model-options-${uid}`;

const brands = ref<BrandOption[]>([]);
const models = ref<ModelOption[]>([]);
let modelsRequest = 0;

const fetchOptions = async (url: string) => {
    const response = await fetch(url, {
        credentials: 'include',
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        throw new Error(`Error ${response.status}`);
    }

    return response.json();
};

const loadBrands = async () => {
    try {
        brands.value = await fetchOptions('/api/vehicles/brands');
    } catch {
        brands.value = [];
    }
};

const loadModels = async (brand: string) => {
    const request = ++modelsRequest;
    const trimmed = brand.trim();

    if (!trimmed) {
        models.value = [];
        return;
    }

    try {
        const data = await fetchOptions(`/api/vehicles/models/${encodeURIComponent(trimmed)}`);
        if (request === modelsRequest) {
            models.value = data;
        }
    } catch {
        if (request === modelsRequest) {
            models.value = [];
        }
    }
};

const onBrandInput = (value: string | number) => {
    emit('update:brand', String(value));
    emit('update:model', '');
};

const onModelInput = (value: string | number) => {
    emit('update:model', String(value));
};

onMounted(loadBrands);

watch(() => props.brand, (brand) => loadModels(brand), { immediate: true });
</script>

<template>
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div class="space-y-2">
      <Label :for="brandInputId">Marca</Label>
      <Input
        :id="brandInputId"
        :model-value="brand"
        :list="brandListId"
        placeholder="Escribe o elige la marca"
        autocomplete="off"
        :class="{ 'border-destructive': errors?.brand }"
        @update:model-value="onBrandInput"
      />
      <datalist :id="brandListId">
        <option v-for="option in brands" :key="option.id" :value="option.name" />
      </datalist>
      <p v-if="errors?.brand" class="text-sm text-destructive">{{ errors.brand }}</p>
    </div>

    <div class="space-y-2">
      <Label :for="modelInputId">Modelo</Label>
      <Input
        :id="modelInputId"
        :model-value="model"
        :list="modelListId"
        placeholder="Escribe o elige el modelo"
        autocomplete="off"
        :class="{ 'border-destructive': errors?.model }"
        @update:model-value="onModelInput"
      />
      <datalist :id="modelListId">
        <option v-for="option in models" :key="option.id" :value="option.name" />
      </datalist>
      <p v-if="errors?.model" class="text-sm text-destructive">{{ errors.model }}</p>
    </div>
  </div>
</template>
