<script setup lang="ts">
import { onMounted, provide, ref } from 'vue';
import { useFcm } from '@/Composables/useFcm';
import { Toaster } from 'vue-sonner';

import AppSidebar from '@/Components/AppSidebar.vue';
import OnboardingTour from '@/Components/OnboardingTour.vue';
import WebHeader from '@/Components/WebHeader.vue';
import WebMainContent from '@/Components/WebMainContent.vue';

const { registerFcm, addListeners } = useFcm();

const sidebarOpen = ref(true);
const mobileOpen = ref(false);

provide('sidebarOpen', sidebarOpen);
provide('mobileSidebarOpen', mobileOpen);

onMounted(() => {
    if ('PushNotifications' in window) {
        registerFcm();
        addListeners();
    }
});
</script>

<template>
    <div class="flex h-dvh w-full overflow-hidden p-2 gap-2">
        <!-- Sidebar (desktop) - glass premium con luz superior -->
        <aside
            :class="[
                'hidden md:flex h-full z-30 shrink-0 transition-all duration-500 ease-in-out',
                sidebarOpen ? 'w-64' : 'w-16',
                'dark:bg-slate-950/60 backdrop-blur-2xl',
                'bg-white/65 backdrop-blur-xl',
                'border-r dark:border-white/5 border-white/80',
                'dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]',
                'shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]',
            ]"
        >
            <AppSidebar :collapsed="!sidebarOpen" />
        </aside>

        <!-- Sidebar (mobile drawer) -->
        <transition
            enter-active-class="transition-transform duration-300 ease-out"
            leave-active-class="transition-transform duration-300 ease-in"
            enter-from-class="-translate-x-full"
            leave-to-class="-translate-x-full"
        >
            <aside
                v-if="mobileOpen"
                class="fixed inset-y-2 left-2 z-50 flex h-auto w-72 flex-col transition-all duration-300",
                'dark:bg-slate-950/60 backdrop-blur-2xl',
                'bg-white/65 backdrop-blur-xl',
                'border dark:border-white/5 border-white/80',
                'dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]',
                'shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]',
            ]"
            >
                <AppSidebar :collapsed="false" @navigate="mobileOpen = false" />
            </aside>
        </transition>

        <!-- Right column: Header + Main -->
        <div class="flex h-full min-w-0 flex-1 flex-col gap-2 overflow-hidden">
            <WebHeader>
                <template #header>
                    <slot name="header" />
                </template>
                <template #header-actions>
                    <slot name="header-actions" />
                </template>
            </WebHeader>

            <WebMainContent>
                <slot />
            </WebMainContent>
        </div>

        <Toaster position="top-right" rich-colors />
        <OnboardingTour />
    </div>
</template>
