<script setup lang="ts">
import { computed, ref } from 'vue';
import WebLayout from '@/layouts/WebLayout.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Button } from '@/Components/ui/button';
import PageCard from '@/Components/PageCard.vue';
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';
import { useConfirm } from '@/Composables/useConfirm';
import { usePwaInstall } from '@/Composables/usePwaInstall';
import { formatDate } from '@/lib/format';
import { User, Lock, Download, Eye, Smartphone, Share2, Sparkles, Bell } from 'lucide-vue-next';

type EmailType = 'itv' | 'seguro' | 'mensaje' | 'presupuesto' | 'invitacion';

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
    profileHidden?: boolean;
    alertInApp?: boolean;
    alertByEmail?: boolean;
    emailPreferences?: Record<EmailType, boolean>;
}>();

const page = usePage();
const user = (page.props.auth as any).user;
const aiDocumentConsentAt = computed(() => (page.props.aiDocumentConsentAt as string | null | undefined) ?? null);
const hasAiDocumentConsent = computed(() => Boolean(aiDocumentConsentAt.value));
const { confirm } = useConfirm();
const revokingDocumentConsent = ref(false);
const visibilityForm = useForm({ hidden: props.profileHidden ?? false });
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

        <div class="space-y-6">
            <div>
                <h2 class="text-xl font-semibold text-foreground mb-1">Configuración de la cuenta</h2>
                <p class="text-sm text-muted-foreground">Administra tu perfil y preferencias</p>
            </div>

            <PageCard>
                <template #title>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
                            <User class="h-5 w-5" />
                            Información personal
                        </CardTitle>
                    </CardHeader>
                </template>

                <CardContent>
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                    />
                </CardContent>
            </PageCard>

            <PageCard>
                <template #title>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
                            <Lock class="h-5 w-5" />
                            Cambiar contraseña
                        </CardTitle>
                    </CardHeader>
                </template>

                <CardContent>
                    <UpdatePasswordForm />
                </CardContent>
            </PageCard>

            <PageCard>
                <template #title>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
                            <Eye class="h-5 w-5" />
                            Perfil de aficionado
                        </CardTitle>
                    </CardHeader>
                </template>

                <CardContent>
                    <p class="mb-4 text-sm text-muted-foreground">
                        Los usuarios con cuenta pueden ver tu nombre, tus coches del club, tus rutas públicas y lo que aportas al foro.
                    </p>
                    <div class="flex items-center gap-3">
                        <Switch
                            id="profile_hidden"
                            :model-value="visibilityForm.hidden"
                            :disabled="visibilityForm.processing"
                            @update:model-value="toggleProfile"
                        />
                        <Label for="profile_hidden">Ocultar mi perfil a los demás</Label>
                    </div>
                    <p v-if="visibilityForm.errors.hidden" class="mt-2 text-sm text-destructive">{{ visibilityForm.errors.hidden }}</p>
                    <p v-if="visibilityForm.recentlySuccessful" class="mt-2 text-sm text-muted-foreground">Guardado.</p>
                    <Button as-child variant="outline" class="mt-4">
                        <Link :href="route('profile.show', user.id)">Ver mi perfil</Link>
                    </Button>
                </CardContent>
            </PageCard>

            <PageCard>
                <template #title>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
                            <Bell class="h-5 w-5" />
                            Avisos
                        </CardTitle>
                    </CardHeader>
                </template>

                <CardContent>
                    <p class="mb-4 text-sm text-muted-foreground">
                        Elige por dónde quieres recibir los avisos de ITV, seguro y mantenimiento.
                    </p>
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <Switch
                                id="alert_in_app"
                                :model-value="alertForm.in_app"
                                :disabled="alertForm.processing"
                                @update:model-value="saveAlertPreferences({ in_app: $event })"
                            />
                            <Label for="alert_in_app">En la app</Label>
                        </div>
                        <div class="flex items-center gap-3">
                            <Switch
                                id="alert_by_email"
                                :model-value="alertForm.email"
                                :disabled="alertForm.processing"
                                @update:model-value="saveAlertPreferences({ email: $event })"
                            />
                            <Label for="alert_by_email">Por correo</Label>
                        </div>
                    </div>
                    <p v-if="alertForm.errors.in_app || alertForm.errors.email" class="mt-2 text-sm text-destructive">
                        {{ alertForm.errors.in_app || alertForm.errors.email }}
                    </p>
                    <p v-if="alertForm.recentlySuccessful" class="mt-2 text-sm text-muted-foreground">Guardado.</p>

                    <div class="mt-6 space-y-3 border-t border-border pt-4">
                        <p class="text-sm font-medium text-foreground">Qué correos quieres recibir</p>
                        <p class="text-sm text-muted-foreground">
                            Elige uno a uno los avisos que te llegan por correo. Cada correo trae un enlace para darte de baja de ese tipo.
                        </p>
                        <div v-for="option in emailTypeOptions" :key="option.key" class="flex items-start gap-3">
                            <Switch
                                :id="`email_${option.key}`"
                                :model-value="emailForm[option.key]"
                                :disabled="emailForm.processing"
                                @update:model-value="saveEmailPreferences(option.key, $event)"
                            />
                            <div class="min-w-0">
                                <Label :for="`email_${option.key}`">{{ option.label }}</Label>
                                <p class="text-xs text-muted-foreground">{{ option.hint }}</p>
                            </div>
                        </div>
                        <p v-if="Object.keys(emailForm.errors).length" class="text-sm text-destructive" role="alert">
                            {{ Object.values(emailForm.errors)[0] }}
                        </p>
                        <p v-if="emailForm.recentlySuccessful" class="text-sm text-muted-foreground">Guardado.</p>
                    </div>
                </CardContent>
            </PageCard>

            <PageCard>
                <template #title>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
                            <Smartphone class="h-5 w-5" />
                            Instalar la app
                        </CardTitle>
                    </CardHeader>
                </template>

                <CardContent>
                    <p v-if="appInstalled" class="text-sm text-muted-foreground">
                        GarageOS ya está instalada en este dispositivo.
                    </p>
                    <template v-else>
                        <p class="mb-4 text-sm text-muted-foreground">
                            Ten GarageOS en la pantalla de inicio de tu móvil o como una app en el ordenador.
                        </p>
                        <Button v-if="canInstall" type="button" @click="installApp">
                            <Download class="h-4 w-4" />
                            Instalar GarageOS
                        </Button>
                        <p v-else-if="isIos" class="text-sm text-foreground">
                            En iPhone: pulsa <Share2 class="inline h-4 w-4" aria-hidden="true" /> Compartir y luego «Añadir a pantalla de inicio».
                        </p>
                        <p v-else class="text-sm text-muted-foreground">
                            Desde el menú de tu navegador elige «Instalar aplicación» o «Añadir a pantalla de inicio».
                        </p>
                    </template>
                </CardContent>
            </PageCard>

            <PageCard>
                <template #title>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
                            <Sparkles class="h-5 w-5" />
                            Leer documentos con IA
                        </CardTitle>
                    </CardHeader>
                </template>

                <CardContent>
                    <template v-if="hasAiDocumentConsent">
                        <p class="mb-2 text-sm text-muted-foreground">
                            Has dado permiso para enviar fichas técnicas, facturas e informes de ITV a un servicio externo de IA solo para leerlos.
                            <span v-if="aiDocumentConsentAt" class="block text-xs">Aceptado el {{ formatDate(aiDocumentConsentAt) }}.</span>
                        </p>
                        <Button variant="outline" :disabled="revokingDocumentConsent" @click="revokeDocumentConsent">
                            {{ revokingDocumentConsent ? 'Retirando…' : 'Retirar permiso' }}
                        </Button>
                    </template>
                    <p v-else class="text-sm text-muted-foreground">
                        No has dado permiso para leer documentos con IA. Te lo pediremos la primera vez que pulses «Leer con IA».
                    </p>
                    <p class="mt-3 text-xs text-muted-foreground">
                        <a :href="route('privacy')" class="text-primary underline" target="_blank" rel="noopener noreferrer">Política de privacidad</a>
                    </p>
                </CardContent>
            </PageCard>

            <PageCard>
                <template #title>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-lg font-semibold">
                            <Download class="h-5 w-5" />
                            Mis datos
                        </CardTitle>
                    </CardHeader>
                </template>

                <CardContent>
                    <p class="mb-4 text-sm text-muted-foreground">
                        Descarga una copia de todo lo que has guardado o borra tu cuenta.
                    </p>
                    <Button as-child variant="outline">
                        <Link :href="route('data-export.index')">Ver opciones</Link>
                    </Button>
                </CardContent>
            </PageCard>
        </div>
    </WebLayout>
</template>
