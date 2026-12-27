<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { Camera, Upload } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';

const props = withDefaults(
    defineProps<{
        id?: string;
        accept?: string;
        multiple?: boolean;
        disabled?: boolean;
        chooseLabel?: string;
        captureLabel?: string;
    }>(),
    {
        accept: 'image/jpeg,image/png,image/webp',
        multiple: false,
        disabled: false,
        chooseLabel: 'Elegir archivo',
        captureLabel: 'Hacer foto',
    },
);

const emit = defineEmits<{ select: [files: File[]] }>();

const uid = useId();
const fileInput = ref<HTMLInputElement | null>(null);
const cameraInput = ref<HTMLInputElement | null>(null);
const chooseId = computed(() => props.id ?? `${uid}-file`);
const cameraId = computed(() => `${uid}-camera`);

const onChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = '';

    if (files.length) emit('select', props.multiple ? files : files.slice(0, 1));
};
</script>

<template>
    <div class="flex flex-wrap gap-2">
        <Button type="button" variant="outline" :disabled="disabled" @click="fileInput?.click()">
            <Upload class="h-4 w-4" /> {{ chooseLabel }}
        </Button>
        <Button type="button" :disabled="disabled" @click="cameraInput?.click()">
            <Camera class="h-4 w-4" /> {{ captureLabel }}
        </Button>
        <input
            :id="chooseId"
            ref="fileInput"
            type="file"
            class="sr-only"
            tabindex="-1"
            :accept="accept"
            :multiple="multiple"
            :aria-label="chooseLabel"
            @change="onChange"
        />
        <input
            :id="cameraId"
            ref="cameraInput"
            type="file"
            class="sr-only"
            tabindex="-1"
            accept="image/*"
            capture="environment"
            :multiple="multiple"
            :aria-label="captureLabel"
            @change="onChange"
        />
    </div>
</template>
