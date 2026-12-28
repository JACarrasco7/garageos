<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { Label } from '@/Components/ui/label';

const props = defineProps<{
    provider: {
        id: number;
        business_name: string;
        type: string;
        bio: string;
    };
}>();

const form = useForm({
    business_name: props.provider.business_name,
    type: props.provider.type,
    bio: props.provider.bio,
});

const submit = () => {
    form.put(route('providers.update', props.provider.id));
};
</script>

<template>
    <Head title="Editar mi negocio" />

    <WebLayout>
        <template #header>Proveedores</template>

        <div class="mx-auto max-w-2xl">
            <Card>
                <CardHeader>
                    <CardTitle>Editar mi negocio</CardTitle>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="space-y-1">
                            <Label for="business_name">Nombre del negocio</Label>
                            <Input id="business_name" v-model="form.business_name" required />
                        </div>

                        <div class="space-y-1">
                            <Label for="type">Tipo de servicio</Label>
                            <select id="type" v-model="form.type" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" required>
                                <option value="">Elige uno…</option>
                                <option value="taller">Taller mecánico</option>
                                <option value="electricidad">Electricidad del coche</option>
                                <option value="pintura">Pintura y chapa</option>
                                <option value="neumatica">Neumáticos</option>
                                <option value="transmision">Transmisión</option>
                                <option value="frenos">Frenos</option>
                            </select>
                            <p v-if="form.errors.type" class="text-sm text-destructive">{{ form.errors.type }}</p>
                        </div>

                        <div class="space-y-1">
                            <Label for="bio">Descripción</Label>
                            <Textarea id="bio" v-model="form.bio" rows="4" />
                            <p v-if="form.errors.bio" class="text-sm text-destructive">{{ form.errors.bio }}</p>
                        </div>

                        <p v-if="form.errors.business_name" class="text-sm text-destructive">{{ form.errors.business_name }}</p>

                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Guardando…' : 'Guardar cambios' }}
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </div>
    </WebLayout>
</template>
