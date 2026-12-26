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
        <!-- Sidebar (desktop) - glass premium -->
        <aside :class="[
            'hidden md:flex h-full z-30 shrink-0 transition-all duration-500 ease-in-out',
            sidebarOpen ? 'w-64' : 'w-16',
            'glass-panel-base',
        ]">
            <WebSidebar :collapsed="!sidebarOpen" />
        </aside>

        <!-- Sidebar (mobile drawer) -->
        <div v-if="mobileOpen" class="fixed inset-0 z-40 bg-black/40 md:hidden" @click="mobileOpen = false" />
        <transition
            enter-active-class="transition-transform duration-300 ease-out"
            leave-active-class="transition-transform duration-300 ease-in"
            enter-from-class="-translate-x-full"
            leave-to-class="-translate-x-full"
        >
            <aside
                v-if="mobileOpen"
                class="fixed inset-y-2 left-2 z-50 flex w-72 flex-col overflow-hidden rounded-xl bg-background shadow-xl md:hidden"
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
        <AiChatWidget v-if="$page.props.assistant" />
        <FlashMessages />
    </div>
</template>
