<script setup lang="ts">
import AuthCardLayout from '@/layouts/auth/AuthCardLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string;
    mailFailed?: boolean;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <AuthCardLayout>
        <Head title="Recuperar contraseña" />

        <div class="space-y-6">
            <div class="text-center">
                <h1 class="text-[30px] font-extrabold leading-tight text-foreground">¿Olvidaste tu contraseña?</h1>
                <p class="mt-1 text-base text-muted-foreground">Te enviamos un enlace para restablecerla</p>
            </div>

            <div
                v-if="status"
                :class="mailFailed
                    ? 'rounded-[10px] bg-destructive/10 p-3 text-sm font-medium text-destructive'
                    : 'rounded-[10px] bg-success/10 p-3 text-sm font-medium text-success'"
            >
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="space-y-2">
                    <Label for="email">Correo electrónico</Label>
                    <Input
                        id="email"
                        type="email"
                        v-model="form.email"
                        class="h-11"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="tu@email.com"
                    />
                    <p v-if="form.errors.email" class="text-sm text-destructive">{{ form.errors.email }}</p>
                </div>

                <BigButton type="submit" :disabled="form.processing">
                    Enviar enlace
                </BigButton>
            </form>
        </div>
    </AuthCardLayout>
</template>
