<script setup lang="ts">
import { computed, ref } from 'vue';
import WebLayout from '@/layouts/WebLayout.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import BigButton from '@/Components/BigButton.vue';
import PageCard from '@/Components/PageCard.vue';
import { Button } from '@/Components/ui/button';
import PushSettings from '@/Components/PushSettings.vue';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';
import { useConfirm } from '@/Composables/useConfirm';
import { usePwaInstall } from '@/Composables/usePwaInstall';
import { formatDate } from '@/lib/format';
import { Share2 } from 'lucide-vue-next';

type EmailType = 'itv' | 'seguro' | 'mensaje' | 'presupuesto' | 'invitacion';

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
    profileHidden?: boolean;
    messagePolicy?: 'all' | 'nobody';
    blockedUsers?: { id: number; name: string }[];
    alertInApp?: boolean;
    alertByEmail?: boolean;
    emailPreferences?: Record<EmailType, boolean>;
    push?: { enabled: boolean; public_key: string; devices: number };
}>();

const page = usePage();
const user = (page.props.auth as any).user;
const aiDocumentConsentAt = computed(() => (page.props.aiDocumentConsentAt as string | null | undefined) ?? null);
const hasAiDocumentConsent = computed(() => Boolean(aiDocumentConsentAt.value));
const { confirm } = useConfirm();
const revokingDocumentConsent = ref(false);
const unblockingId = ref<number | null>(null);
const visibilityForm = useForm({ hidden: props.profileHidden ?? false });
const messageForm = useForm({ policy: props.messagePolicy ?? 'all' });
const alertForm = useForm({ in_app: props.alertInApp ?? true, email: props.alertByEmail ?? true });
const emailForm = useForm({
    itv: props.emailPreferences?.itv ?? true,
    seguro: props.emailPreferences?.seguro ?? true,
    mensaje: props.emailPreferences?.mensaje ?? true,
    presupuesto: props.emailPreferences?.presupuesto ?? true,
    invitacion: props.emailPreferences?.invitacion ?? true,
});
const emailTypeOptions: { key: EmailType; label: string; hint: string }[] = [
    { key: 'itv', label: 'Avisos de ITV', hint: 'Cuando se acerca o vence la ITV de un coche tuyo.' },
    { key: 'seguro', label: 'Avisos del seguro', hint: 'Cuando se acerca o vence el seguro de un coche tuyo.' },
    { key: 'mensaje', label: 'Mensajes nuevos', hint: 'Cuando alguien te escribe por un anuncio.' },
    { key: 'presupuesto', label: 'Presupuestos', hint: 'Cuando un taller te responde o un cliente te pide presupuesto.' },
    { key: 'invitacion', label: 'Invitaciones', hint: 'Cuando alguien te invita a compartir su coche.' },
];
const { installed: appInstalled, canInstall, isIos, install: installApp } = usePwaInstall();

const saveAlertPreferences = (changes: { in_app?: boolean; email?: boolean }) => {
    Object.assign(alertForm, changes);
    alertForm.patch(route('profile.alerts'), { preserveScroll: true });
};

const saveEmailPreferences = (type: EmailType, value: boolean) => {
    emailForm[type] = value;
    emailForm.patch(route('profile.emails'), { preserveScroll: true });
};

const toggleProfile = (hidden: boolean) => {
    visibilityForm.hidden = hidden;
    visibilityForm.patch(route('profile.visibility'), { preserveScroll: true });
};

const saveMessagePolicy = () => {
    messageForm.patch(route('profile.messages'), { preserveScroll: true });
};

const unblock = async (blocked: { id: number; name: string }) => {
    const accepted = await confirm({
        title: `Desbloquear a ${blocked.name}`,
        message: 'Volveréis a veros en la actividad y el buscador, y podréis escribiros y seguiros si queréis.',
        confirmLabel: 'Desbloquear',
    });
    if (!accepted) return;

    unblockingId.value = blocked.id;
    router.delete(route('profile.unblock', blocked.id), {
        preserveScroll: true,
        onFinish: () => {
            unblockingId.value = null;
        },
    });
};

const revokeDocumentConsent = async () => {
    const accepted = await confirm({
        title: 'Retirar permiso de lectura de documentos con IA',
        message: 'Si retiras el permiso, la próxima vez que quieras leer un documento con IA tendrás que aceptarlo de nuevo.',
        confirmLabel: 'Retirar permiso',
        destructive: true,
    });
    if (!accepted) return;

    revokingDocumentConsent.value = true;
    router.delete(route('ai-document-consent.destroy'), {
        preserveScroll: true,
        onFinish: () => {
            revokingDocumentConsent.value = false;
        },
    });
};
</script>

<template>
    <Head title="Perfil" />

    <WebLayout>
        <template #header>
            Perfil
        </template>

        <div class="mx-auto max-w-2xl space-y-6">
            <PageCard title="Información personal">
                <div class="pt-1">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                    />
                </div>
            </PageCard>

            <PageCard title="Cambiar contraseña">
                <div class="pt-1">
                    <UpdatePasswordForm />
                </div>
            </PageCard>

            <PageCard title="Seguridad de la cuenta">
                <div class="space-y-3 pt-1">
                    <p class="text-[15px] text-muted-foreground">
                        Añade un código de tu móvil al entrar, además de la contraseña.
                    </p>
                    <BigButton variant="secondary" :href="route('two-factor.show')">Verificación en dos pasos</BigButton>
                </div>
            </PageCard>

            <PageCard title="Perfil de aficionado">
                <div class="space-y-3 pt-1">
                    <p class="text-[15px] text-muted-foreground">
                        Los usuarios con cuenta pueden ver tu nombre, tus coches del club, tus rutas públicas y lo que aportas al foro.
                    </p>
                    <div class="flex min-h-11 items-center gap-3">
                        <Switch
                            id="profile_hidden"
                            :model-value="visibilityForm.hidden"
                            :disabled="visibilityForm.processing"
                            @update:model-value="toggleProfile"
                        />
                        <Label for="profile_hidden">Ocultar mi perfil a los demás</Label>
                    </div>
                    <p v-if="visibilityForm.errors.hidden" class="text-sm text-destructive">{{ visibilityForm.errors.hidden }}</p>
                    <p v-if="visibilityForm.recentlySuccessful" class="text-[15px] text-muted-foreground" role="status">Guardado.</p>
                    <BigButton variant="secondary" :href="route('profile.show', user.id)">Ver mi perfil</BigButton>
                </div>
            </PageCard>

            <PageCard title="Mensajes y bloqueos">
                <div class="space-y-4 pt-1">
                    <div class="space-y-2">
                        <Label for="message_policy">Quién puede escribirme</Label>
                        <select
                            id="message_policy"
                            v-model="messageForm.policy"
                            :disabled="messageForm.processing"
                            class="h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                            @change="saveMessagePolicy"
                        >
                            <option value="all">Todos</option>
                            <option value="nobody">Nadie</option>
                        </select>
                        <p class="text-[15px] text-muted-foreground">
                            Si eliges «Nadie», solo podrán escribirte en conversaciones que ya tengas abiertas. Con el perfil oculto no se te puede escribir.
                        </p>
                        <p v-if="messageForm.errors.policy" class="text-sm text-destructive">{{ messageForm.errors.policy }}</p>
                        <p v-if="messageForm.recentlySuccessful" class="text-[15px] text-muted-foreground" role="status">Guardado.</p>
                    </div>

                    <div class="space-y-2 border-t border-rule-soft pt-4">
                        <p class="text-[17px] font-bold text-foreground">Personas bloqueadas</p>
                        <p class="text-[15px] text-muted-foreground">
                            Con una persona bloqueada ninguno de los dos puede escribirse, comentar en lo del otro, seguirse ni apuntarse a sus quedadas, y no os enseñáis en la actividad ni en el buscador. La otra persona no recibe aviso.
                        </p>
                        <p v-if="!blockedUsers?.length" class="text-[15px] text-muted-foreground">No has bloqueado a nadie.</p>
                        <ul v-else>
                            <li
                                v-for="blocked in blockedUsers"
                                :key="blocked.id"
                                class="flex min-h-11 items-center justify-between gap-3 border-t border-rule-soft py-2 first:border-t-0 first:pt-0"
                            >
                                <span class="min-w-0 break-words text-[15px] font-bold text-foreground">{{ blocked.name }}</span>
                                <Button
                                    variant="outline"
                                    class="min-h-11 shrink-0"
                                    :disabled="unblockingId === blocked.id"
                                    @click="unblock(blocked)"
                                >
                                    {{ unblockingId === blocked.id ? 'Desbloqueando…' : 'Desbloquear' }}
                                </Button>
                            </li>
                        </ul>
                    </div>
                </div>
            </PageCard>

            <PageCard title="Avisos">
                <div class="space-y-3 pt-1">
                    <p class="text-[15px] text-muted-foreground">
                        Elige por dónde quieres recibir los avisos de ITV, seguro y mantenimiento.
                    </p>
                    <div class="flex min-h-11 items-center gap-3">
                        <Switch
                            id="alert_in_app"
                            :model-value="alertForm.in_app"
                            :disabled="alertForm.processing"
                            @update:model-value="saveAlertPreferences({ in_app: $event })"
                        />
                        <Label for="alert_in_app">En la app</Label>
                    </div>
                    <div class="flex min-h-11 items-center gap-3">
                        <Switch
                            id="alert_by_email"
                            :model-value="alertForm.email"
                            :disabled="alertForm.processing"
                            @update:model-value="saveAlertPreferences({ email: $event })"
                        />
                        <Label for="alert_by_email">Por correo</Label>
                    </div>
                    <p v-if="alertForm.errors.in_app || alertForm.errors.email" class="text-sm text-destructive">
                        {{ alertForm.errors.in_app || alertForm.errors.email }}
                    </p>
                    <p v-if="alertForm.recentlySuccessful" class="text-[15px] text-muted-foreground" role="status">Guardado.</p>

                    <PushSettings v-if="push?.enabled" :public-key="push.public_key" />

                    <div class="space-y-3 border-t border-rule-soft pt-4">
                        <p class="text-[17px] font-bold text-foreground">Qué correos quieres recibir</p>
                        <p class="text-[15px] text-muted-foreground">
                            Elige uno a uno los avisos que te llegan por correo. Cada correo trae un enlace para darte de baja de ese tipo.
                        </p>
                        <div v-for="option in emailTypeOptions" :key="option.key" class="flex min-h-11 items-start gap-3">
                            <Switch
                                :id="`email_${option.key}`"
                                :model-value="emailForm[option.key]"
                                :disabled="emailForm.processing"
                                @update:model-value="saveEmailPreferences(option.key, $event)"
                            />
                            <div class="min-w-0">
                                <Label :for="`email_${option.key}`">{{ option.label }}</Label>
                                <p class="text-[15px] text-muted-foreground">{{ option.hint }}</p>
                            </div>
                        </div>
                        <p v-if="Object.keys(emailForm.errors).length" class="text-sm text-destructive" role="alert">
                            {{ Object.values(emailForm.errors)[0] }}
                        </p>
                        <p v-if="emailForm.recentlySuccessful" class="text-[15px] text-muted-foreground" role="status">Guardado.</p>
                    </div>
                </div>
            </PageCard>

            <PageCard title="Instalar la app">
                <div class="space-y-3 pt-1">
                    <p v-if="appInstalled" class="text-[15px] text-muted-foreground">
                        GarageOS ya está instalada en este dispositivo.
                    </p>
                    <template v-else>
                        <p class="text-[15px] text-muted-foreground">
                            Ten GarageOS en la pantalla de inicio de tu móvil o como una app en el ordenador.
                        </p>
                        <BigButton v-if="canInstall" type="button" @click="installApp">
                            Instalar GarageOS
                        </BigButton>
                        <p v-else-if="isIos" class="text-[15px] text-foreground">
                            En iPhone: pulsa <Share2 class="inline h-4 w-4" aria-hidden="true" /> Compartir y luego «Añadir a pantalla de inicio».
                        </p>
                        <p v-else class="text-[15px] text-muted-foreground">
                            Desde el menú de tu navegador elige «Instalar aplicación» o «Añadir a pantalla de inicio».
                        </p>
                    </template>
                </div>
            </PageCard>

            <PageCard title="Leer documentos con IA">
                <div class="space-y-3 pt-1">
                    <template v-if="hasAiDocumentConsent">
                        <p class="text-[15px] text-muted-foreground">
                            Has dado permiso para enviar fichas técnicas, facturas e informes de ITV a un servicio externo de IA solo para leerlos.
                            <span v-if="aiDocumentConsentAt" class="block text-sm">Aceptado el {{ formatDate(aiDocumentConsentAt) }}.</span>
                        </p>
                        <BigButton variant="secondary" :disabled="revokingDocumentConsent" @click="revokeDocumentConsent">
                            {{ revokingDocumentConsent ? 'Retirando…' : 'Retirar permiso' }}
                        </BigButton>
                    </template>
                    <p v-else class="text-[15px] text-muted-foreground">
                        No has dado permiso para leer documentos con IA. Te lo pediremos la primera vez que pulses «Leer con IA».
                    </p>
                    <p class="text-[15px]">
                        <a :href="route('privacy')" class="inline-flex min-h-11 items-center text-link underline" target="_blank" rel="noopener noreferrer">Política de privacidad</a>
                    </p>
                </div>
            </PageCard>

            <PageCard title="Mis datos">
                <div class="space-y-3 pt-1">
                    <p class="text-[15px] text-muted-foreground">
                        Descarga una copia de todo lo que has guardado o borra tu cuenta.
                    </p>
                    <BigButton variant="secondary" :href="route('data-export.index')">Ver opciones</BigButton>
                </div>
            </PageCard>
        </div>
    </WebLayout>
</template>