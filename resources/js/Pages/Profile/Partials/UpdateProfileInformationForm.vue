<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Link, useForm, usePage } from '@inertiajs/vue3';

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
</script>

<template>
    <section>
        <form
            @submit.prevent="form.patch(route('profile.update'), {
                onSuccess: () => { form.current_password = ''; },
            })"
            class="space-y-6"
        >
            <div>
                <Label for="name">Nombre</Label>

                <Input
                    id="name"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <p v-if="form.errors.name" class="text-sm text-destructive mt-2">{{ form.errors.name }}</p>
            </div>

            <div>
                <Label for="email">Correo</Label>

                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <p v-if="form.errors.email" class="text-sm text-destructive mt-2">{{ form.errors.email }}</p>
            </div>

            <div v-if="emailChanged">
                <Label for="current_password">Contraseña actual</Label>

                <Input
                    id="current_password"
                    type="password"
                    class="mt-1 block w-full"
                    v-model="form.current_password"
                    autocomplete="current-password"
                />

                <p class="mt-1 text-xs text-muted-foreground">Te la pedimos para confirmar el cambio de correo.</p>
                <p v-if="form.errors.current_password" class="text-sm text-destructive mt-2">{{ form.errors.current_password }}</p>
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-muted-foreground">
                    Todavía no has confirmado tu correo.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-muted-foreground underline hover:text-foreground focus:outline-none"
                    >
                        Volver a mandar el correo de confirmación.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600 dark:text-green-400"
                >
                    Te hemos mandado otro correo de confirmación.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="form.processing">Guardar</Button>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-muted-foreground"
                    >
                        Guardado.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
