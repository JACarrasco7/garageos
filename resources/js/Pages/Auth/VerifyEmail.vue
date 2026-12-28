<script setup lang="ts">
import { computed } from 'vue';
import AuthCardLayout from '@/layouts/auth/AuthCardLayout.vue';
import { Button } from '@/Components/ui/button';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    status?: string;
}>();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <AuthCardLayout>
        <Head title="Verificar correo electrónico" />

        <div class="space-y-6">
            <div class="text-center">
                <h2 class="text-2xl font-bold text-foreground">Verifica tu correo electrónico</h2>
                <p class="text-sm text-muted-foreground mt-1">Antes de continuar, confirma tu correo electrónico</p>
            </div>

            <div class="text-sm text-muted-foreground">
                Gracias por registrarte. Te hemos enviado un correo con el enlace para verificar tu cuenta.
                Si no lo encuentras, pide que te lo enviemos de nuevo.
            </div>

            <div
                class="rounded-lg bg-green-50 dark:bg-green-900/20 p-3 text-sm font-medium text-green-700 dark:text-green-300"
                v-if="verificationLinkSent"
            >
                Se ha enviado un nuevo enlace de verificación a tu correo electrónico.
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <Button
                    type="submit"
                    class="w-full"
                    :disabled="form.processing"
                >
                    Reenviar correo de verificación
                </Button>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="block w-full text-center text-sm text-muted-foreground hover:underline"
                >
                    Cerrar sesión
                </Link>
            </form>
        </div>
    </AuthCardLayout>
</template>
