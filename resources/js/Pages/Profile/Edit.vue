<script setup lang="ts">
import WebLayout from '@/layouts/WebLayout.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Button } from '@/Components/ui/button';
import PageCard from '@/Components/PageCard.vue';
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';
import { usePwaInstall } from '@/Composables/usePwaInstall';
import { User, Lock, Download, Eye, Smartphone, Share2 } from 'lucide-vue-next';

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
    profileHidden?: boolean;
}>();

const user = (usePage().props.auth as any).user;
const visibilityForm = useForm({ hidden: props.profileHidden ?? false });
const { installed: appInstalled, canInstall, isIos, install: installApp } = usePwaInstall();

const toggleProfile = (hidden: boolean) => {
    visibilityForm.hidden = hidden;
    visibilityForm.patch(route('profile.visibility'), { preserveScroll: true });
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
