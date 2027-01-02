<script setup lang="ts">
import { computed, ref } from 'vue';
import BigButton from '@/Components/BigButton.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { router, useForm, usePage } from '@inertiajs/vue3';

defineProps<{
    mustVerifyEmail?: Boolean;
    status?: String;
}>();

const user = (usePage().props.auth as any).user;

const form = useForm({
    name: user.name,
    email: user.email,
    current_password: '',
});

const emailChanged = computed(() => form.email !== user.email);
const resendingVerification = ref(false);

const resendVerification = () => {
    if (resendingVerification.value) {
        return;
    }

    resendingVerification.value = true;
    router.post(route('verification.send'), {}, {
        preserveScroll: true,
        onFinish: () => {
            resendingVerification.value = false;
        },
    });
};
</script>

<template>
    <section>
        <form
            @submit.prevent="form.patch(route('profile.update'), {
                onSuccess: () => { form.current_password = ''; },
            })"
            class="space-y-5"
        >
            <div class="space-y-1">
                <Label for="name">Nombre</Label>

                <Input
                    id="name"
                    type="text"
                    class="h-11 w-full"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
            </div>

            <div class="space-y-1">
                <Label for="email">Correo</Label>

                <Input
                    id="email"
                    type="email"
                    class="h-11 w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <p v-if="form.errors.email" class="text-sm text-destructive">{{ form.errors.email }}</p>
            </div>

            <div v-if="emailChanged" class="space-y-1">
                <Label for="current_password">Contraseña actual</Label>

                <Input
                    id="current_password"
                    type="password"
                    class="h-11 w-full"
                    v-model="form.current_password"
                    autocomplete="current-password"
                />

                <p class="text-sm text-muted-foreground">Te la pedimos para confirmar el cambio de correo.</p>
                <p v-if="form.errors.current_password" class="text-sm text-destructive">{{ form.errors.current_password }}</p>
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="space-y-1">
                <p class="text-[15px] text-muted-foreground">
                    Todavía no has confirmado tu correo.
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center text-[15px] text-link underline disabled:pointer-events-none disabled:opacity-50"
                        :disabled="resendingVerification"
                        @click="resendVerification"
                    >
                        {{ resendingVerification ? 'Enviando…' : 'Volver a mandar el correo de confirmación.' }}
                    </button>
                </p>

                <p
                    v-if="status === 'verification-link-sent'"
                    class="text-sm font-medium text-success"
                    role="status"
                >
                    Te hemos mandado otro correo de confirmación.
                </p>
            </div>

            <div class="sticky bottom-[4.5rem] z-30 -mx-5 flex items-center gap-3 border-t border-border bg-card px-4 py-3 pr-20 shadow-lg md:static md:mx-0 md:justify-end md:border-0 md:bg-transparent md:p-0 md:pr-0 md:shadow-none">
                <p v-if="form.recentlySuccessful" class="text-[15px] text-muted-foreground" role="status">
                    Guardado.
                </p>
                <BigButton type="submit" :disabled="form.processing" class="md:w-auto">
                    Guardar
                </BigButton>
            </div>
        </form>
    </section>
</template>