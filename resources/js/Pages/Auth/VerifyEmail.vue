<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import AuthCardLayout from '@/layouts/auth/AuthCardLayout.vue';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    status?: string;
    localVerifyUrl?: string | null;
}>();

const form = useForm({});
const changeEmailForm = useForm({ email: '', current_password: '' });
const deleteForm = useForm({ current_password: '' });
const changeEmailOpen = ref(false);
const deleteDialogOpen = ref(false);
const passwordInput = ref<HTMLInputElement | null>(null);
const changeEmailInput = ref<HTMLInputElement | null>(null);

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);

const emailChanged = computed(
    () => props.status === 'verification-email-changed',
);

const mailFailed = computed(
    () => Boolean(props.status) && !verificationLinkSent.value && !emailChanged.value,
);

const toggleChangeEmail = () => {
    changeEmailOpen.value = !changeEmailOpen.value;
    if (changeEmailOpen.value) {
        nextTick(() => changeEmailInput.value?.focus());
    }
};

const changeEmail = () => {
    changeEmailForm.post(route('verification.change-email'), {
        preserveScroll: true,
        onSuccess: () => {
            changeEmailOpen.value = false;
            changeEmailForm.reset();
        },
        onFinish: () => changeEmailForm.reset('current_password'),
    });
};

const subscriptionError = computed(() => (deleteForm.errors as Record<string, string | undefined>).subscription);

const openDeleteDialog = () => {
    deleteDialogOpen.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const closeDeleteDialog = () => {
    deleteDialogOpen.value = false;
    deleteForm.clearErrors();
    deleteForm.reset();
};

const deleteAccount = () => {
    deleteForm.delete(route('account.delete'), {
        preserveScroll: true,
        onSuccess: () => closeDeleteDialog(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => deleteForm.reset('current_password'),
    });
};
</script>

<template>
    <AuthCardLayout>
        <Head title="Verificar correo electrónico" />

        <div class="space-y-6">
            <div class="text-center">
                <h1 class="text-2xl font-bold text-foreground">Verifica tu correo electrónico</h1>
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

            <div
                class="rounded-lg bg-green-50 dark:bg-green-900/20 p-3 text-sm font-medium text-green-700 dark:text-green-300"
                v-if="emailChanged"
            >
                Hemos cambiado tu correo y enviado un enlace de verificación a la nueva dirección.
            </div>

            <div
                class="rounded-lg bg-red-50 dark:bg-red-900/20 p-3 text-sm font-medium text-red-700 dark:text-red-300"
                v-if="mailFailed"
            >
                {{ status }}
            </div>

            <div v-if="changeEmailOpen" class="space-y-3 rounded-lg border border-border p-4">
                <div class="space-y-2">
                    <Label for="change_email">Nuevo correo electrónico</Label>
                    <Input
                        id="change_email"
                        ref="changeEmailInput"
                        v-model="changeEmailForm.email"
                        type="email"
                        autocomplete="email"
                        @keyup.enter="changeEmail"
                    />
                    <p v-if="changeEmailForm.errors.email" class="text-sm text-destructive">{{ changeEmailForm.errors.email }}</p>
                </div>

                <div class="space-y-2">
                    <Label for="change_email_password">Contraseña actual</Label>
                    <Input
                        id="change_email_password"
                        v-model="changeEmailForm.current_password"
                        type="password"
                        autocomplete="current-password"
                        @keyup.enter="changeEmail"
                    />
                    <p v-if="changeEmailForm.errors.current_password" class="text-sm text-destructive">{{ changeEmailForm.errors.current_password }}</p>
                </div>

                <div class="flex gap-2">
                    <Button type="button" :disabled="changeEmailForm.processing" @click="changeEmail">
                        Guardar correo
                    </Button>
                    <Button type="button" variant="outline" @click="toggleChangeEmail">Cancelar</Button>
                </div>
            </div>

            <div v-if="localVerifyUrl" class="rounded-lg border border-dashed border-border p-3 text-center text-sm">
                <a :href="localVerifyUrl" class="font-medium text-primary underline">
                    Verificar ahora (solo en pruebas locales)
                </a>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <Button
                    type="submit"
                    class="w-full"
                    :disabled="form.processing"
                >
                    Reenviar correo de verificación
                </Button>

                <Button
                    type="button"
                    variant="outline"
                    class="w-full"
                    @click="toggleChangeEmail"
                >
                    Cambiar el correo
                </Button>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="block w-full text-center text-sm text-muted-foreground hover:underline"
                >
                    Cerrar sesión
                </Link>

                <button
                    type="button"
                    class="block w-full text-center text-sm text-destructive hover:underline"
                    @click="openDeleteDialog"
                >
                    Eliminar mi cuenta
                </button>
            </form>

            <Dialog v-model:open="deleteDialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>¿Eliminar tu cuenta?</DialogTitle>
                        <DialogDescription>
                            Esta acción eliminará permanentemente tu cuenta y todos tus datos. Escribe tu contraseña para confirmarlo.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="mt-4 space-y-2">
                        <Label for="current_password">Contraseña actual</Label>
                        <Input
                            id="current_password"
                            ref="passwordInput"
                            v-model="deleteForm.current_password"
                            type="password"
                            autocomplete="current-password"
                            @keyup.enter="deleteAccount"
                        />
                        <p v-if="deleteForm.errors.current_password" class="text-sm text-destructive">{{ deleteForm.errors.current_password }}</p>
                        <p v-if="subscriptionError" class="text-sm text-destructive">{{ subscriptionError }}</p>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" @click="closeDeleteDialog">Cancelar</Button>
                        <Button variant="destructive" :disabled="deleteForm.processing" @click="deleteAccount">
                            Eliminar cuenta
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </AuthCardLayout>
</template>
