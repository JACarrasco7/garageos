<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { cn } from '@/lib/utils';
import { ArrowRight } from 'lucide-vue-next';

interface Trend {
    value: number;
    label?: string;
}

interface Props {
    title: string;
    value: string | number;
    icon: unknown;
    accent?: 'primary' | 'accent' | 'destructive' | 'warning' | 'success';
    description?: string;
    href?: string;
    trend?: Trend;
    pulse?: boolean;
    class?: string;
}

const props = withDefaults(defineProps<Props>(), { accent: 'primary' });

const accentBg = computed(() => {
    const map: Record<NonNullable<Props['accent']>, string> = {
        primary: 'bg-[#22C55E]/10 border-[#22C55E]/20 text-[#22C55E]',
        accent: 'bg-[#FF9233]/10 border-[#FF9233]/20 text-[#FF9233]',
        destructive: 'bg-[#F87171]/10 border-[#F87171]/20 text-[#F87171]',
        warning: 'bg-[#F59E0B]/10 border-[#F59E0B]/20 text-[#F59E0B]',
        success: 'bg-[#22C55E]/10 border-[#22C55E]/20 text-[#22C55E]',
    };
    return map[props.accent];
});

const accentText = computed(() => {
    const map: Record<NonNullable<Props['accent']>, string> = {
        primary: 'text-[#22C55E]',
        accent: 'text-[#FF9233]',
        destructive: 'text-[#F87171]',
        warning: 'text-[#F59E0B]',
        success: 'text-[#22C55E]',
    };
    return map[props.accent];
});

const cardClasses = computed(() =>
    cn(
        'group relative overflow-hidden rounded-2xl border backdrop-blur-xl p-6 transition-all duration-300',
        'bg-white/65 dark:bg-[#0f172a]/40 border border-white/80 dark:border-white/[0.08]',
        'border-t border-l border-white/[0.12] dark:border-t dark:dark:border-l dark:border-white/[0.12]',
        'border-b-transparent border-r-transparent',
        'shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]',
        'hover:bg-white/70 dark:hover:bg-[#0f172a]/50',
        props.href && 'block cursor-pointer',
        props.class,
    ),
);
</script>

<template>
    <Link v-if="href" :href="href" :class="cardClasses">
        <div class="relative flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1 space-y-2">
                <p :class="cn('text-xs font-semibold uppercase tracking-wider', 'text-muted-foreground')">
                    {{ title }}
                </p>
                <p
                    :class="cn(
                        'text-3xl font-bold tracking-tight text-foreground',
                        pulse && 'badge-pulse',
                    )"
                >
                    {{ value }}
                </p>
                <div v-if="description || trend" class="flex items-center gap-3 pt-1">
                    <p
                        v-if="trend"
                        :class="cn(
                            'inline-flex items-center gap-1 text-xs font-semibold',
                            trend.value >= 0 ? 'text-emerald-600' : 'text-red-600',
                        )"
                    >
                        <span>{{ trend.value >= 0 ? '↑' : '↓' }}</span>
                        <span>{{ Math.abs(trend.value) }}%</span>
                        <span v-if="trend.label" class="font-normal text-muted-foreground">{{ trend.label }}</span>
                    </p>
                    <p v-if="description" class="text-xs text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
            </div>

            <div
                :class="cn(
                    'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl backdrop-blur-md border transition-transform duration-300 group-hover:scale-110',
                    accent === 'primary' && 'bg-[#22C55E]/10 border-[#22C55E]/20 text-[#22C55E]',
                    accent === 'accent' && 'bg-[#FF9233]/10 border-[#FF9233]/20 text-[#FF9233]',
                    accent === 'destructive' && 'bg-[#F87171]/10 border-[#F87171]/20 text-[#F87171]',
                )"
            >
                <component :is="icon" class="h-5 w-5" />
            </div>
        </div>

        <span
            :class="cn(
                'mt-4 inline-flex items-center gap-1.5 text-xs font-semibold transition-all duration-200 opacity-0 -translate-x-1 group-hover:opacity-100 group-hover:translate-x-0',
                accentText,
            )"
        >
            Ver detalle
            <ArrowRight class="h-3.5 w-3.5" />
        </span>
    </Link>

    <div v-else :class="cardClasses">
        <div class="relative flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1 space-y-2">
                <p :class="cn('text-xs font-semibold uppercase tracking-wider', 'text-muted-foreground')">
                    {{ title }}
                </p>
                <p
                    :class="cn(
                        'text-3xl font-bold tracking-tight text-foreground',
                        pulse && 'badge-pulse',
                    )"
                >
                    {{ value }}
                </p>
                <div v-if="description || trend" class="flex items-center gap-3 pt-1">
                    <p
                        v-if="trend"
                        :class="cn(
                            'inline-flex items-center gap-1 text-xs font-semibold',
                            trend.value >= 0 ? 'text-emerald-600' : 'text-red-600',
                        )"
                    >
                        <span>{{ trend.value >= 0 ? '↑' : '↓' }}</span>
                        <span>{{ Math.abs(trend.value) }}%</span>
                        <span v-if="trend.label" class="font-normal text-muted-foreground">{{ trend.label }}</span>
                    </p>
                    <p v-if="description" class="text-xs text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
            </div>

            <div
                :class="cn(
                    'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl backdrop-blur-md border transition-transform duration-300 group-hover:scale-110',
                    accent === 'primary' && 'bg-[#22C55E]/10 border-[#22C55E]/20 text-[#22C55E]',
                    accent === 'accent' && 'bg-[#FF9233]/10 border-[#FF9233]/20 text-[#FF9233]',
                    accent === 'destructive' && 'bg-[#F87171]/10 border-[#F87171]/20 text-[#F87171]',
                )"
            >
                <component :is="icon" class="h-5 w-5" />
            </div>
        </div>
    </div>
</template>
