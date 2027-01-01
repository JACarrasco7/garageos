<script setup lang="ts">
import AuthCardLayout from '@/layouts/auth/AuthCardLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    canResetPassword?: boolean;
    status?: string;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => {
            form.reset('password');
        },
    });
};
</script>

<template>
    <AuthCardLayout>
        <Head title="Iniciar sesión" />

        <div class="space-y-6">
            <div class="text-center">
                <h1 class="text-[30px] font-extrabold leading-tight text-foreground">Entrar</h1>
                <p class="mt-1 text-base text-muted-foreground">Entra en tu cuenta</p>
            </div>

            <div v-if="status" class="rounded-[10px] bg-success/10 p-3 text-sm font-medium text-success">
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

                <div class="space-y-2">
                    <Label for="password">Contraseña</Label>
                    <Input
                        id="password"
                        type="password"
                        v-model="form.password"
                        class="h-11"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                    />
                    <p v-if="form.errors.password" class="text-sm text-destructive">{{ form.errors.password }}</p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex min-h-11 items-center gap-2">
                        <Checkbox id="remember" class="h-5 w-5" v-model:checked="form.remember" />
                        <Label for="remember" class="text-sm text-muted-foreground">Recordarme</Label>
                    </div>

                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="inline-flex min-h-11 items-center text-sm font-bold text-link underline"
                    >
                        ¿Olvidaste tu contraseña?
                    </Link>
                </div>

                <BigButton type="submit" :disabled="form.processing">
                    <span v-if="form.processing">Entrando…</span>
                    <span v-else>Entrar</span>
                </BigButton>
            </form>

            <p class="text-center text-sm text-muted-foreground">
                ¿No tienes cuenta?
                <Link :href="route('register')" class="ml-1 inline-flex min-h-11 items-center font-bold text-link underline">
                    Crear cuenta
                </Link>
            </p>
        </div>
    </AuthCardLayout>
</template>
