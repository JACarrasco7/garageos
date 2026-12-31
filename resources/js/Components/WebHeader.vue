<script setup lang="ts">
import { computed, inject, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, Menu } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import ThemeToggle from '@/Components/ThemeToggle.vue';

defineSlots<{
    header: [];
    'header-actions': [];
}>();

const page = usePage();
const mobileOpen = inject('mobileSidebarOpen', ref(false));
const openMenu = () => (mobileOpen.value = true);
const unread = computed(() => page.props.unreadAlerts ?? 0);
</script>

<template>
    <header class="flex min-w-0 items-center gap-2 border-b border-border bg-card px-4 py-3 md:gap-4 md:px-8">
        <Button variant="ghost" size="icon" class="h-11 w-11 shrink-0 rounded-full md:hidden" aria-label="Abrir el menú" @click="openMenu">
            <Menu class="h-5 w-5" />
        </Button>

        <h1 class="min-w-0 flex-1 truncate font-display text-lg font-semibold text-foreground">
            <slot name="header">{{ page.props.title }}</slot>
        </h1>

        <div class="flex shrink-0 items-center gap-1 md:gap-2">
            <slot name="header-actions" />
            <ThemeToggle />
            <Button as-child variant="ghost" size="icon" class="relative h-11 w-11 rounded-full">
                <Link :href="route('alerts.index')" :aria-label="unread ? `Avisos: ${unread} sin leer` : 'Avisos'">
                    <span class="relative">
                        <Bell class="h-4 w-4" />
                        <span
                            v-if="unread"
                            class="absolute -top-2 -right-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[10px] font-semibold text-white"
                        >
                            {{ unread > 9 ? '9+' : unread }}
                        </span>
                    </span>
                </Link>
            </Button>
        </div>
    </header>
</template>
