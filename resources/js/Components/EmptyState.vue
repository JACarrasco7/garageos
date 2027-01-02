<script setup lang="ts">
import type { Component } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Car } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

interface Props {
    title?: string;
    description?: string;
    actionLabel?: string;
    actionHref?: string;
    icon?: Component;
    compact?: boolean;
}

withDefaults(defineProps<Props>(), {
    icon: () => Car,
    compact: false,
});
</script>

<template>
    <div :class="cn('text-center', compact ? 'p-6' : 'p-10')">
        <div class="flex flex-col items-center gap-4">
            <div
                :class="cn(
                    'flex items-center justify-center rounded-2xl',
                    compact ? 'h-14 w-14' : 'h-20 w-20',
                    'bg-accent text-primary',
                )"
            >
                <component :is="icon" :class="compact ? 'h-7 w-7' : 'h-10 w-10'" />
            </div>

            <div class="max-w-sm space-y-1.5">
                <h2 :class="cn('font-bold tracking-tight', compact ? 'text-[17px]' : 'text-xl', 'text-foreground')">
                    {{ title || 'Sin resultados' }}
                </h2>
                <p v-if="description" class="text-[15px] text-muted-foreground">
                    {{ description || 'No se encontraron elementos para mostrar.' }}
                </p>
            </div>

            <Link
                v-if="actionLabel && actionHref"
                :href="actionHref"
                class="inline-flex min-h-11 items-center gap-2 rounded-[10px] bg-primary px-5 text-base font-bold text-primary-foreground hover:bg-primary/90"
            >
                {{ actionLabel }}
            </Link>
            <slot v-else-if="$slots.action" name="action" />
        </div>
    </div>
</template>
