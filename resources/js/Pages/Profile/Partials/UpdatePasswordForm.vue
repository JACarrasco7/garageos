<script setup lang="ts">
import BigButton from '@/Components/BigButton.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref<HTMLInputElement | null>(null);
const currentPasswordInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <form @submit.prevent="updatePassword" class="space-y-5">
            <div class="space-y-1">
                <Label for="current_password">Contraseña actual</Label>

                <Input
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    class="h-11 w-full"
                    autocomplete="current-password"
                />

                <p v-if="form.errors.current_password" class="text-sm text-destructive">{{ form.errors.current_password }}</p>
            </div>

            <div class="space-y-1">
                <Label for="password">Contraseña nueva</Label>

                <Input
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    class="h-11 w-full"
                    autocomplete="new-password"
                />

                <p v-if="form.errors.password" class="text-sm text-destructive">{{ form.errors.password }}</p>
            </div>

            <div class="space-y-1">
                <Label for="password_confirmation">Repite la contraseña nueva</Label>

                <Input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    class="h-11 w-full"
                    autocomplete="new-password"
                />

                <p v-if="form.errors.password_confirmation" class="text-sm text-destructive">{{ form.errors.password_confirmation }}</p>
            </div>

            <div class="sticky bottom-[4.5rem] z-30 -mx-5 flex items-center gap-3 border-t border-border bg-card px-4 py-3 pr-20 shadow-lg md:static md:mx-0 md:justify-end md:border-0 md:bg-transparent md:p-0 md:pr-0 md:shadow-none">
                <p v-if="form.recentlySuccessful" class="text-[15px] text-muted-foreground" role="status">
                    Guardado.
                </p>
                <BigButton type="submit" :disabled="form.processing" class="md:w-auto">
                    Guardar contraseña
                </BigButton>
            </div>
        </form>
    </section>
</template>