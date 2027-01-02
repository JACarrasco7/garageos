<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import AuthCardLayout from '@/layouts/auth/AuthCardLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';
import { useLogout } from '@/Composables/useLogout';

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
const { logout } = useLogout();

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
                <h1 class="text-[30px] font-extrabold leading-tight text-foreground">Verifica tu correo electrónico</h1>
                <p class="mt-1 text-base text-muted-foreground">Antes de continuar, confirma tu correo electrónico</p>
            </div>

            <div class="text-[15px] text-muted-foreground">
                Gracias por registrarte. Te hemos enviado un correo con el enlace para verificar tu cuenta.
                Si no lo encuentras, pide que te lo enviemos de nuevo.
            </div>

            <div
                class="rounded-[10px] bg-success/10 p-3 text-sm font-medium text-success"
                v-if="verificationLinkSent"
            >
                Se ha enviado un nuevo enlace de verificación a tu correo electrónico.
            </div>

            <div
                class="rounded-[10px] bg-success/10 p-3 text-sm font-medium text-success"
                v-if="emailChanged"
            >
                Hemos cambiado tu correo y enviado un enlace de verificación a la nueva dirección.
            </div>

            <div
                class="rounded-[10px] bg-destructive/10 p-3 text-sm font-medium text-destructive"
                v-if="mailFailed"
            >
                {{ status }}
            </div>

            <div v-if="changeEmailOpen" class="space-y-3 rounded-[10px] border border-border p-4">
                <div class="space-y-2">
                    <Label for="change_email">Nuevo correo electrónico</Label>
                    <Input
                        id="change_email"
                        ref="changeEmailInput"
                        v-model="changeEmailForm.email"
                        type="email"
                        class="h-11"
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
                        class="h-11"
                        autocomplete="current-password"
                        @keyup.enter="changeEmail"
                    />
                    <p v-if="changeEmailForm.errors.current_password" class="text-sm text-destructive">{{ changeEmailForm.errors.current_password }}</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button type="button" class="min-h-11" :disabled="changeEmailForm.processing" @click="changeEmail">
                        Guardar correo
                    </Button>
                    <Button type="button" variant="outline" class="min-h-11" @click="toggleChangeEmail">Cancelar</Button>
                </div>
            </div>

            <div v-if="localVerifyUrl" class="rounded-[10px] border border-dashed border-border p-3 text-center text-sm">
                <a :href="localVerifyUrl" class="inline-flex min-h-11 items-center font-bold text-link underline">
                    Verificar ahora (solo en pruebas locales)
                </a>
            </div>

            <form @submit.prevent="submit" class="space-y-3">
                <BigButton type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Enviando…' : 'Reenviar correo de verificación' }}
                </BigButton>

                <BigButton type="button" variant="secondary" @click="toggleChangeEmail">
                    Cambiar el correo
                </BigButton>

                <button
                    type="button"
                    class="flex min-h-11 w-full items-center justify-center text-center text-sm text-muted-foreground hover:underline"
                    @click="logout"
                >
                    Cerrar sesión
                </button>

                <button
                    type="button"
                    class="flex min-h-11 w-full items-center justify-center text-center text-sm text-destructive hover:underline"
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
