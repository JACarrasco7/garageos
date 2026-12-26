<script setup lang="ts">
import WebLayout from '@/layouts/WebLayout.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/Components/ui/button';
import PageCard from '@/Components/PageCard.vue';
import { CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { User, Lock, Download } from 'lucide-vue-next';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();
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
