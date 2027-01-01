<script setup lang="ts">
import AuthCardLayout from '@/layouts/auth/AuthCardLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Checkbox } from '@/Components/ui/checkbox';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    gdpr_consent: false,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        gdpr_consent: data.gdpr_consent ? '1' : '0',
    })).post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const showPassword = ref(false);
const showConfirmation = ref(false);
</script>

<template>
    <AuthCardLayout>
        <Head title="Crear cuenta" />

        <div class="space-y-5">
            <div class="text-center">
                <h1 class="text-[30px] font-extrabold leading-tight text-foreground">Crear cuenta</h1>
                <p class="mt-1 text-base text-muted-foreground">Gratis. Después añades tu coche con seis datos.</p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="space-y-2">
                    <Label for="name">Nombre</Label>
                    <Input
                        id="name"
                        type="text"
                        v-model="form.name"
                        class="h-11"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Tu nombre"
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <div class="space-y-2">
                    <Label for="email">Correo electrónico</Label>
                    <Input
                        id="email"
                        type="email"
                        v-model="form.email"
                        class="h-11"
                        required
                        autocomplete="username"
                        placeholder="tu@email.com"
                    />
                    <p v-if="form.errors.email" class="text-sm text-destructive">{{ form.errors.email }}</p>
                </div>

                <div class="space-y-2">
                    <Label for="password">Contraseña</Label>
                    <div class="relative">
                        <Input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            v-model="form.password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="h-11 pr-12"
                        />
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-muted-foreground"
                            :aria-label="showPassword ? 'Ocultar la contraseña' : 'Ver la contraseña'"
                            :aria-pressed="showPassword"
                            @click="showPassword = !showPassword"
                        >
                            <component :is="showPassword ? EyeOff : Eye" class="h-4 w-4" />
                        </button>
                    </div>
                    <p class="text-xs text-muted-foreground">Al menos 8 caracteres.</p>
                    <p v-if="form.errors.password" class="text-sm text-destructive">{{ form.errors.password }}</p>
                </div>

                <div class="space-y-2">
                    <Label for="password_confirmation">Repetir contraseña</Label>
                    <div class="relative">
                        <Input
                            id="password_confirmation"
                            :type="showConfirmation ? 'text' : 'password'"
                            v-model="form.password_confirmation"
                            required
                            autocomplete="new-password"
                            class="h-11 pr-12"
                        />
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-muted-foreground"
                            :aria-label="showConfirmation ? 'Ocultar la contraseña' : 'Ver la contraseña'"
                            :aria-pressed="showConfirmation"
                            @click="showConfirmation = !showConfirmation"
                        >
                            <component :is="showConfirmation ? EyeOff : Eye" class="h-4 w-4" />
                        </button>
                    </div>
                    <p v-if="form.errors.password_confirmation" class="text-sm text-destructive">{{ form.errors.password_confirmation }}</p>
                </div>

                <div class="flex items-start gap-2 py-1">
                    <Checkbox
                        id="gdpr_consent"
                        class="mt-0.5 h-5 w-5"
                        :model-value="form.gdpr_consent"
                        @update:model-value="form.gdpr_consent = Boolean($event)"
                    />
                    <Label for="gdpr_consent" class="text-sm font-normal leading-snug">
                        <span>
                            Acepto las <a :href="route('terms')" target="_blank" rel="noopener noreferrer" class="font-semibold text-link underline">condiciones de uso</a>
                            y la <a :href="route('privacy')" target="_blank" rel="noopener noreferrer" class="font-semibold text-link underline">política de privacidad</a>
                            y el tratamiento de mis datos
                        </span>
                    </Label>
                </div>
                <p v-if="form.errors.gdpr_consent" class="text-sm text-destructive">{{ form.errors.gdpr_consent }}</p>

                <BigButton type="submit" :disabled="form.processing">
                    <span v-if="form.processing">Creando cuenta…</span>
                    <span v-else>Crear cuenta</span>
                </BigButton>
            </form>

            <p class="text-center text-sm text-muted-foreground">
                ¿Ya tienes cuenta?
                <Link :href="route('login')" class="ml-1 inline-flex min-h-11 items-center font-bold text-link underline">
                    Entrar
                </Link>
            </p>
        </div>
    </AuthCardLayout>
</template>
