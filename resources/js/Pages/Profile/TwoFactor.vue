<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import PageCard from '@/Components/PageCard.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';

defineProps<{
    enabled: boolean;
    recommended: boolean;
    pending: boolean;
    secret: string | null;
    qr: string | null;
    recoveryCodes: string[] | null;
}>();

const passwordForm = useForm({ password: '' });
const confirmForm = useForm({ code: '' });
const codeForm = useForm({ code: '' });
const showPassword = ref(false);

const begin = () => {
    passwordForm.post(route('two-factor.begin'), {
        preserveScroll: true,
        onFinish: () => passwordForm.reset('password'),
    });
};

const confirm = () => {
    confirmForm.post(route('two-factor.confirm'), {
        preserveScroll: true,
        onFinish: () => confirmForm.reset('code'),
    });
};

const cancel = () => router.post(route('two-factor.cancel'), {}, { preserveScroll: true });

const disable = () => {
    passwordForm.delete(route('two-factor.destroy'), {
        preserveScroll: true,
        onFinish: () => passwordForm.reset('password'),
    });
};
</script>

<template>
    <Head title="Segundo paso" />

    <WebLayout>
        <template #header>Segundo paso</template>

        <div class="mx-auto max-w-2xl space-y-6">
            <PageCard title="Verificación en dos pasos">
                <div class="space-y-4 pt-1">
                    <p v-if="recommended && !enabled" class="rounded-[10px] bg-warning/10 p-3 text-[15px] text-foreground" role="note">
                        Tu cuenta puede administrar o moderar contenido: activa el segundo paso cuanto antes para que nadie entre solo con tu contraseña.
                    </p>

                    <template v-if="enabled">
                        <p class="text-[15px] text-muted-foreground">
                            El segundo paso está activado. Al entrar desde un dispositivo nuevo te pediremos un código de 6 dígitos de tu app de autenticación.
                        </p>

                        <div v-if="recoveryCodes?.length" class="space-y-2 rounded-[10px] border border-rule bg-card p-3">
                            <p class="text-[15px] font-bold text-foreground">Guarda estos códigos de recuperación</p>
                            <p class="text-[15px] text-muted-foreground">Cada uno sirve una sola vez, si pierdes el móvil. No se vuelven a enseñar.</p>
                            <ul class="grid grid-cols-2 gap-1 font-mono text-[15px] text-foreground">
                                <li v-for="code in recoveryCodes" :key="code">{{ code }}</li>
                            </ul>
                        </div>

                        <form @submit.prevent="disable" class="space-y-2 border-t border-rule-soft pt-4">
                            <Label for="disable_password">Tu contraseña</Label>
                            <Input
                                id="disable_password"
                                type="password"
                                v-model="passwordForm.password"
                                class="h-11"
                                required
                                autocomplete="current-password"
                            />
                            <p v-if="passwordForm.errors.password" class="text-sm text-destructive" role="alert">{{ passwordForm.errors.password }}</p>
                            <BigButton type="button" variant="secondary" :disabled="passwordForm.processing" @click="disable">
                                Quitar segundo paso
                            </BigButton>
                        </form>
                    </template>

                    <template v-else-if="pending">
                        <p class="text-[15px] text-muted-foreground">
                            Escanea el código con tu app de autenticación (Google Authenticator, Authy, 1Password…) y escribe el código de 6 dígitos que te muestre.
                        </p>
                        <img v-if="qr" :src="qr" alt="Código QR para la app de autenticación" class="h-56 w-56 self-start rounded-[10px] bg-white p-2" />
                        <p class="text-[15px] text-muted-foreground">
                            ¿No puedes escanear? Escribe esta clave en la app:
                            <span class="block break-all font-mono text-[15px] text-foreground" data-testid="two-factor-secret">{{ secret }}</span>
                        </p>

                        <form @submit.prevent="confirm" class="space-y-2">
                            <Label for="code">Código de 6 dígitos</Label>
                            <Input id="code" type="text" inputmode="numeric" autocomplete="one-time-code" v-model="confirmForm.code" class="h-11" required />
                            <p v-if="confirmForm.errors.code" class="text-sm text-destructive" role="alert">{{ confirmForm.errors.code }}</p>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <BigButton type="submit" :disabled="confirmForm.processing">Activar</BigButton>
                                <BigButton type="button" variant="secondary" :disabled="confirmForm.processing" @click="cancel">
                                    Cancelar
                                </BigButton>
                            </div>
                        </form>
                    </template>

                    <template v-else>
                        <p class="text-[15px] text-muted-foreground">
                            Añade un código de 6 dígitos de tu móvil al entrar. Es opcional, pero si alguien saca tu contraseña no podrá entrar sin él.
                        </p>

                        <div v-if="!showPassword">
                            <BigButton type="button" @click="showPassword = true">Activar segundo paso</BigButton>
                        </div>

                        <form v-else @submit.prevent="begin" class="space-y-2">
                            <Label for="begin_password">Para activarlo, escribe tu contraseña</Label>
                            <Input
                                id="begin_password"
                                type="password"
                                v-model="passwordForm.password"
                                class="h-11"
                                required
                                autocomplete="current-password"
                            />
                            <p v-if="passwordForm.errors.password" class="text-sm text-destructive" role="alert">{{ passwordForm.errors.password }}</p>
                            <BigButton type="submit" :disabled="passwordForm.processing">Continuar</BigButton>
                        </form>
                    </template>
                </div>
            </PageCard>
        </div>
    </WebLayout>
</template>
