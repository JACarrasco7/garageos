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
    year?: string | number | null;
    errors?: { brand?: string; model?: string };
    modelHint?: string;
    columns?: 2 | 3;
}>(), {
    year: null,
    errors: () => ({}),
    modelHint: undefined,
    columns: 2,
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

    const year = String(props.year ?? '').trim();
    const query = /^\d{4}$/.test(year) ? `?year=${year}` : '';

    try {
        const data = await fetchOptions(`/api/vehicles/models/${encodeURIComponent(trimmed)}${query}`);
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

const sameName = (a: string, b: string) => a.localeCompare(b, 'es', { sensitivity: 'base' }) === 0;

// «volksw» o «volkswagen» acaban siendo «Volkswagen» si no hay otra marca posible.
const completeName = (typed: string, options: { name: string }[]) => {
    const value = typed.trim();
    if (!value) return value;
    const exact = options.find((option) => sameName(option.name, value));
    const partial = options.filter((option) => sameName(option.name.slice(0, value.length), value));
    return exact?.name ?? (value.length >= 3 && partial.length === 1 ? partial[0].name : value);
};

const onBrandBlur = () => {
    const name = completeName(props.brand, brands.value);
    if (name !== props.brand) emit('update:brand', name);
};

onMounted(async () => {
    await loadBrands();
    if (props.brand) loadModels(props.brand);
});

// Solo se piden modelos de marcas conocidas: no hay que preguntar en cada letra.
// Al cambiar el año se refrescan las sugerencias, pero no se borra lo escrito.
watch(() => [props.brand, props.year], () => {
    const brand = props.brand.trim();
    if (brands.value.some((option) => sameName(option.name, brand))) loadModels(brand);
    else models.value = [];
});
</script>

<template>
  <div class="grid grid-cols-1 gap-4" :class="columns === 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2'">
    <div class="space-y-2">
      <Label :for="brandInputId">Marca</Label>
      <Input
        :id="brandInputId"
        :model-value="brand"
        :list="brandListId"
        placeholder="Escribe o elige la marca"
        autocomplete="off"
        :class="{ 'border-destructive': errors?.brand }"
        required
        maxlength="50"
        @update:model-value="onBrandInput"
        @blur="onBrandBlur"
      />
      <datalist :id="brandListId">
        <option v-for="option in brands" :key="option.id" :value="option.name" />
      </datalist>
      <p v-if="errors?.brand" class="text-sm text-destructive">{{ errors.brand }}</p>
    </div>

    <slot name="middle" />

    <div class="space-y-2">
      <Label :for="modelInputId">Modelo</Label>
      <Input
        :id="modelInputId"
        :model-value="model"
        :list="modelListId"
        placeholder="Escribe o elige el modelo"
        autocomplete="off"
        :class="{ 'border-destructive': errors?.model }"
        required
        maxlength="80"
        @update:model-value="onModelInput"
      />
      <datalist :id="modelListId">
        <option v-for="option in models" :key="option.id" :value="option.name" />
      </datalist>
      <p v-if="modelHint" class="text-sm text-muted-foreground">{{ modelHint }}</p>
      <p v-if="errors?.model" class="text-sm text-destructive">{{ errors.model }}</p>
    </div>

    <slot />
  </div>
</template>
