<script setup lang="ts">
import { computed, inject, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, Menu } from 'lucide-vue-next';
import PageHeader from '@/Components/PageHeader.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

defineSlots<{
    header: [];
    'header-actions': [];
    subtitle?: [];
}>();

const page = usePage();
const mobileOpen = inject('mobileSidebarOpen', ref(false));
const openMenu = () => (mobileOpen.value = true);
const unread = computed(() => page.props.unreadAlerts ?? 0);
</script>

<template>
    <PageHeader>
        <template #leading>
            <button
                type="button"
                class="flex min-h-11 min-w-11 items-center justify-center rounded-full text-night-link hover:bg-night-track hover:text-night-fg md:hidden"
                aria-label="Abrir el menú"
                @click="openMenu"
            >
                <Menu class="h-5 w-5" />
            </button>
        </template>

        <template #title>
            <h1 class="min-w-0 truncate text-[30px] font-extrabold leading-tight text-night-fg">
                <slot name="header">{{ page.props.title }}</slot>
            </h1>
        </template>

        <template v-if="$slots.subtitle" #subtitle>
            <slot name="subtitle" />
        </template>

        <template #actions>
            <slot name="header-actions" />
            <ThemeToggle />
            <Link
                :href="route('alerts.index')"
                class="relative flex min-h-11 min-w-11 items-center justify-center rounded-full text-night-link hover:bg-night-track hover:text-night-fg"
                :aria-label="unread ? `Avisos: ${unread} sin leer` : 'Avisos'"
            >
                <span class="relative">
                    <Bell class="h-5 w-5" />
                    <span
                        v-if="unread"
                        class="absolute -top-2 -right-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[10px] font-semibold text-destructive-foreground"
                    >
                        {{ unread > 9 ? '9+' : unread }}
                    </span>
                </span>
            </Link>
        </template>
    </PageHeader>
</template>
