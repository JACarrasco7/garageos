<script setup lang="ts">
import { computed, onMounted, provide, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useFcm } from '@/Composables/useFcm';

import FlashMessages from '@/Components/FlashMessages.vue';
import AiChatWidget from '@/Components/AiChatWidget.vue';
import InstallAppPrompt from '@/Components/InstallAppPrompt.vue';
import MobileTabBar from '@/Components/MobileTabBar.vue';
import WebHeader from '@/Components/WebHeader.vue';
import WebMainContent from '@/Components/WebMainContent.vue';
import WebSidebar from '@/Components/WebSidebar.vue';

const { registerFcm, addListeners } = useFcm();
const page = usePage();
const suspension = computed(() => (page.props as { suspension?: { until: string | null; reason: string | null } | null }).suspension ?? null);
const suspensionUntil = computed(() => (suspension.value?.until
    ? new Date(suspension.value.until).toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' })
    : null));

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
    <div class="relative flex h-dvh w-full overflow-clip bg-background">
        <!-- Sidebar (desktop) - glass premium -->
        <aside :class="[
            'hidden md:flex h-full z-30 shrink-0 border-r border-border bg-sidebar transition-[width] duration-300',
            sidebarOpen ? 'w-64' : 'w-16',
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
                class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col overflow-hidden bg-sidebar shadow-xl md:hidden"
            >
                <WebSidebar :collapsed="false" @navigate="mobileOpen = false" />
            </aside>
        </transition>

        <!-- Right column: Header + Main -->
        <div class="flex h-full min-w-0 flex-1 flex-col overflow-hidden">
            <WebHeader>
                <template #header>
                    <slot name="header" />
                </template>
                <template #header-actions>
                    <slot name="header-actions" />
                </template>
            </WebHeader>

            <WebMainContent>
                <div
                    v-if="suspension"
                    role="alert"
                    class="rounded-[10px] border border-destructive bg-destructive/10 px-4 py-3 text-[15px] text-destructive"
                >
                    <p class="font-bold">
                        Tu cuenta está suspendida{{ suspensionUntil ? ` hasta el ${suspensionUntil}` : ' sin fecha de fin' }}.
                    </p>
                    <p v-if="suspension.reason" class="mt-1">Motivo: {{ suspension.reason }}</p>
                    <p class="mt-1">
                        Puedes entrar, ver y descargar tus datos y borrar tu cuenta, pero no publicar, comentar, escribir ni pedir presupuestos.
                    </p>
                </div>
                <slot />
                <InstallAppPrompt />
            </WebMainContent>
        </div>

        <!-- Barra inferior en móvil -->
        <MobileTabBar />

        <!-- IA Chat Widget -->
        <AiChatWidget v-if="$page.props.assistant" />
        <FlashMessages />
    </div>
</template>
