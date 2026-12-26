<script setup lang="ts">
import { onMounted, provide, ref } from 'vue';
import { useFcm } from '@/Composables/useFcm';

import FlashMessages from '@/Components/FlashMessages.vue';
import AiChatWidget from '@/Components/AiChatWidget.vue';
import OnboardingTour from '@/Components/OnboardingTour.vue';
import WebHeader from '@/Components/WebHeader.vue';
import WebMainContent from '@/Components/WebMainContent.vue';
import WebSidebar from '@/Components/WebSidebar.vue';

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
    <div class="relative flex h-dvh w-full overflow-hidden p-2 gap-2 bg-linear-to-br from-[#006633]/20 via-[#005533]/70 to-[#004422]/20">
        <!-- <div class="relative flex h-dvh w-full overflow-hidden p-2 gap-2 bg-radial from-[#006633]/40 via-[#005533]/60 to-[#004422]/30"> -->

        <!-- Fondo Ambiental Heritage -->
        <!-- <div class="absolute inset-0 pointer-events-none rounded-3xl">
            <div class="absolute -top-40 -left-40 w-[500px] h-[500px] bg-green-500/25 rounded-full blur-[120px]"></div>
            <div class="absolute top-10 -right-40 w-[500px] h-[500px] bg-green-500/15 rounded-full blur-[140px]"></div>
            <div class="absolute top-1/3 left-1/3 w-96 h-96 bg-green/15 rounded-full blur-[100px]"></div>
            <div class="absolute -bottom-40 left-1/4 w-[500px] h-[500px] bg-[#006633]/30 rounded-full blur-[120px]"></div>
        </div> -->

        <!-- Sidebar (desktop) - glass premium -->
        <aside :class="[
            'hidden md:flex h-full z-30 shrink-0 transition-all duration-500 ease-in-out',
            sidebarOpen ? 'w-64' : 'w-16',
            'glass-panel-base',
        ]">
            <WebSidebar :collapsed="!sidebarOpen" />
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
                class="fixed inset-y-2 left-2 z-50 flex h-auto w-72 flex-col transition-all duration-300 glass-panel"
            >
                <WebSidebar :collapsed="false" @navigate="mobileOpen = false" />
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

        <!-- IA Chat Widget -->
        <AiChatWidget />
        <FlashMessages />
    </div>
</template>
