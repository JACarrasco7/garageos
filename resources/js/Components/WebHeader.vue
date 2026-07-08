<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Search, Bell } from 'lucide-vue-next';
import { Avatar, AvatarFallback, AvatarImage } from '@/Components/ui/avatar';
import { Input } from '@/Components/ui/input';
import { Button } from '@/Components/ui/button';
import ThemeToggle from '@/Components/ThemeToggle.vue';

defineSlots<{
    header: [];
    'header-actions': [];
}>();

const page = usePage();
const user = (page.props.auth as any)?.user;
</script>

<template>
    <header
        class="flex items-center justify-between p-3 gap-4 transition-all duration-500",
        'dark:bg-[#0f172a]/40 backdrop-blur-xl',
        'dark:border dark:border-white/[0.08]',
        'dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]',
        'dark:border-t dark:border-l dark:border-white/[0.12]',
        'dark:border-b-transparent dark:border-r-transparent',
        'bg-white/65 backdrop-blur-xl',
        'border border-white/80',
        'shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]',
        'border-t border-l border-white/[0.12]',
        'border-b-transparent border-r-transparent',
    ]"
    >
        <div class="flex items-center gap-6 flex-1">
            <div class="flex flex-col flex-1 min-w-0">
                <slot name="header" />
            </div>

            <!-- Global Search - cristal premium -->
            <div class="hidden md:flex items-center relative max-w-md w-full">
                <div class="absolute left-3 h-4 w-4 flex items-center justify-center">
                    <Search class="h-4 w-4 text-muted-foreground" />
                </div>
                <Input
                    placeholder="Buscar vehículo, documento..."
                    class="pl-9 h-9 text-sm transition-all duration-300",
                    'dark:bg-white/5 dark:border-white/10 dark:focus:bg-white/10',
                    'dark:text-foreground dark:placeholder:text-muted-foreground/70',
                    'bg-white/60 border-white/70 focus:bg-white/70',
                    'text-slate-900 placeholder:text-slate-500',
                ]"
                />
            </div>
        </div>

        <div class="flex items-center gap-3">
            <slot name="header-actions" />
            <ThemeToggle />
            <Button
                variant="ghost"
                size="icon"
                class="rounded-full h-9 w-9 transition-all duration-200",
                'dark:hover:bg-white/10 dark:text-foreground',
                'hover:bg-slate-100 text-slate-900',
            >
                <div class="relative">
                    <Bell class="h-4 w-4" />
                    <span class="absolute -top-1 -right-1 h-2 w-2 rounded-full",
                        'dark:bg-[#CC0000] dark:shadow-[0_0_8px_rgba(204,0,0,0.6)]',
                        'bg-[#CC0000] shadow-[0_0_8px_rgba(204,0,0,0.6)]',
                    ]"></span>
                </div>
            </Button>
        </div>
    </header>
</template>
