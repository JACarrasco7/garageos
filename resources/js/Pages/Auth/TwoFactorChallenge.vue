<script setup lang="ts">
import AuthCardLayout from '@/layouts/auth/AuthCardLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    code: '',
});

const submit = () => {
    form.post(route('two-factor.challenge'), {
        onFinish: () => form.reset('code'),
    });
};
</script>

<template>
    <AuthCardLayout>
        <Head title="Segundo paso" />

        <div class="space-y-6">
            <div class="text-center">
                <h1 class="text-[30px] font-extrabold leading-tight text-foreground">Segundo paso</h1>
                <p class="mt-1 text-base text-muted-foreground">
                    Escribe el código de 6 dígitos de tu app de autenticación o un código de recuperación.
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="space-y-2">
                    <Label for="code">Código</Label>
                    <Input
                        id="code"
                        type="text"
                        inputmode="text"
                        autocomplete="one-time-code"
                        v-model="form.code"
                        class="h-11"
                        required
                        autofocus
                    />
                    <p v-if="form.errors.code" class="text-sm text-destructive" role="alert">{{ form.errors.code }}</p>
                </div>

                <BigButton type="submit" :disabled="form.processing">Comprobar</BigButton>
            </form>

            <p class="text-center text-sm text-muted-foreground">
                ¿No es tuya esta cuenta?
                <Link :href="route('login')" class="ml-1 inline-flex min-h-11 items-center font-bold text-link underline">
                    Volver a entrar
                </Link>
            </p>
        </div>
    </AuthCardLayout>
</template>
