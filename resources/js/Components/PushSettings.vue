<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { BellRing, Share2, Smartphone } from 'lucide-vue-next';
import BigButton from '@/Components/BigButton.vue';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';
import { usePush } from '@/Composables/usePush';
import { usePwaInstall } from '@/Composables/usePwaInstall';

const props = defineProps<{
    publicKey: string;
}>();

const { isSupported, permission, subscribed, busy, error, refresh, enable, disable } = usePush();
const { isIos, installed } = usePwaInstall();

onMounted(refresh);

// En iPhone solo llegan los avisos si la web está añadida a la pantalla de inicio.
const needsIosInstall = computed(() => isIos.value && !installed.value);
const blocked = computed(() => permission.value === 'denied');
const canSwitch = computed(() => isSupported.value && !blocked.value && !needsIosInstall.value);

const onToggle = async (value: boolean) => {
    if (value) {
        await enable(props.publicKey);
    } else {
        await disable();
    }
    refresh();
};

const sendTest = () => {
    router.post(route('push.test'), {}, { preserveScroll: true });
};
</script>

<template>
    <div class="space-y-3 border-t border-rule-soft pt-4" data-testid="push-settings">
        <div class="flex items-start gap-2">
            <BellRing class="mt-0.5 h-5 w-5 shrink-0 text-primary" aria-hidden="true" />
            <div class="min-w-0">
                <p class="text-[17px] font-bold text-foreground">Avisos en el móvil</p>
                <p class="text-[15px] text-muted-foreground">
                    Recibe en este dispositivo los avisos de ITV, seguro, mensajes y presupuestos, aunque no tengas la web abierta.
                </p>
            </div>
        </div>

        <p v-if="needsIosInstall" class="text-[15px] text-foreground">
            En iPhone los avisos solo llegan si instalas GarageOS en la pantalla de inicio: pulsa
            <Share2 class="inline h-4 w-4" aria-hidden="true" /> Compartir y luego «Añadir a pantalla de inicio».
            Luego vuelve aquí y activa el interruptor.
        </p>

        <p v-else-if="!isSupported" class="text-[15px] text-muted-foreground">
            Este navegador no admite avisos en el móvil. Prueba con Chrome, Edge, Firefox o Safari en una versión reciente.
        </p>

        <p v-else-if="blocked" class="text-[15px] text-foreground">
            Has bloqueado los avisos para este sitio. Para activarlos, abre los ajustes del sitio en tu navegador (el candado o
            los tres puntos junto a la dirección), permite las notificaciones y recarga la página.
        </p>

        <template v-else>
            <div class="flex min-h-11 items-center gap-3">
                <Switch
                    id="push_device"
                    :model-value="subscribed"
                    :disabled="busy || !canSwitch"
                    @update:model-value="onToggle"
                />
                <Label for="push_device">Avisos en este dispositivo</Label>
            </div>
            <p v-if="error" class="text-sm text-destructive" role="alert">{{ error }}</p>
            <p v-if="subscribed" class="text-[15px] text-muted-foreground" role="status">
                Este dispositivo recibirá avisos de GarageOS.
            </p>
            <BigButton v-if="subscribed" variant="secondary" :disabled="busy" @click="sendTest">
                <Smartphone class="h-5 w-5" aria-hidden="true" /> Enviar prueba
            </BigButton>
        </template>
    </div>
</template>
