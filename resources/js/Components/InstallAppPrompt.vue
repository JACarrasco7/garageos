<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Download, Share2, Smartphone, X } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { usePwaInstall } from '@/Composables/usePwaInstall';

const { showInstallPrompt, canInstall, isIos, install, dismiss } = usePwaInstall();
const page = usePage();
const canShowInstallPrompt = computed(() => Boolean(page.props.auth?.user) && Boolean(page.props.hasVehicles));
</script>

<template>
    <aside
        v-if="showInstallPrompt && canShowInstallPrompt"
        class="relative mx-4 mb-4 flex shrink-0 items-start gap-3 rounded-xl border border-border bg-card p-3 shadow-sm sm:mx-auto sm:max-w-md"
        role="status"
        aria-live="polite"
    >
        <Smartphone class="mt-0.5 h-5 w-5 shrink-0 text-primary" aria-hidden="true" />
        <div class="min-w-0 flex-1">
            <p class="text-sm font-medium">Instalar GarageOS</p>
            <p v-if="canInstall" class="text-xs text-muted-foreground">
                Tenla a mano como una app, sin abrir el navegador.
            </p>
            <p v-else-if="isIos" class="text-xs text-muted-foreground">
                Pulsa <Share2 class="inline h-3.5 w-3.5" aria-hidden="true" /> Compartir y luego «Añadir a pantalla de inicio».
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-1">
            <Button v-if="canInstall" type="button" size="sm" class="min-h-11" @click="install">
                <Download class="h-4 w-4" /> Instalar
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                class="h-11 w-11"
                aria-label="Descartar aviso de instalación"
                @click="dismiss"
            >
                <X class="h-4 w-4" />
            </Button>
        </div>
    </aside>
</template>
