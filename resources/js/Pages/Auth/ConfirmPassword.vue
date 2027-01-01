<script setup lang="ts">
import AuthCardLayout from '@/layouts/auth/AuthCardLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <AuthCardLayout>
        <Head title="Confirmar contraseña" />

        <div class="space-y-6">
            <div class="text-center">
                <h1 class="text-[30px] font-extrabold leading-tight text-foreground">Área segura</h1>
                <p class="mt-1 text-base text-muted-foreground">Confirma tu contraseña para continuar</p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="space-y-2">
                    <Label for="password">Contraseña</Label>
                    <Input
                        id="password"
                        type="password"
                        v-model="form.password"
                        class="h-11"
                        required
                        autocomplete="current-password"
                        autofocus
                        placeholder="••••••••"
                    />
                    <p v-if="form.errors.password" class="text-sm text-destructive">{{ form.errors.password }}</p>
                </div>

                <BigButton type="submit" :disabled="form.processing">
                    Confirmar
                </BigButton>
            </form>
        </div>
    </AuthCardLayout>
</template>
