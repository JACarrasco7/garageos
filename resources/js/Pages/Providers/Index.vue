<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Badge } from '@/Components/ui/badge';
import { Star, Store } from 'lucide-vue-next';

const props = defineProps<{
    meta: { title: string; description: string };
    providers: {
        data: Array<{
            id: number;
            business_name: string;
            type: string;
            bio: string;
            rating: number;
            review_count: number;
            logo: string | null;
            user: { name: string };
            services: Array<{ name: string; price: number }>;
        }>;
    };
}>();

const typeLabels: Record<string, string> = {
    taller: 'Taller mecánico',
    electricidad: 'Electricidad del coche',
    pintura: 'Pintura y chapa',
    neumatica: 'Neumáticos',
    transmision: 'Transmisión',
    frenos: 'Frenos',
};

const typeLabel = (type: string) => typeLabels[type] ?? type;
</script>

<template>
    <Head :title="props.meta.title">
        <meta name="description" :content="props.meta.description" />
    </Head>

    <WebLayout>
        <template #header>Proveedores</template>

        <div class="mx-auto max-w-4xl space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted-foreground">
                    Talleres y negocios que se han dado de alta. Si buscas un taller para tu coche, míralos en Talleres.
                </p>
                <Button as-child>
                    <Link :href="route('providers.create')">Darme de alta como proveedor</Link>
                </Button>
            </div>

            <div
                v-if="!props.providers.data.length"
                class="rounded-xl border border-dashed border-border bg-card px-6 py-12 text-center"
            >
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-muted">
                    <Store class="h-7 w-7 text-muted-foreground" />
                </div>
                <h2 class="mb-1 font-medium text-foreground">Todavía no hay proveedores</h2>
                <p class="mx-auto mb-4 max-w-md text-sm text-muted-foreground">
                    Cuando un taller o negocio se dé de alta, saldrá aquí. Si lo que buscas es un taller para tu coche, entra en Talleres.
                </p>
                <Button as-child>
                    <Link :href="route('workshops.public')">Ir a Talleres</Link>
                </Button>
            </div>

            <div v-else class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <Card v-for="provider in props.providers.data" :key="provider.id">
                    <CardHeader>
                        <div class="flex items-center gap-3">
                            <img
                                v-if="provider.logo"
                                :src="provider.logo"
                                :alt="provider.business_name"
                                width="48"
                                height="48"
                                loading="lazy"
                                class="w-12 h-12 rounded-full object-cover"
                            />
                            <div>
                                <CardTitle class="text-lg">{{ provider.business_name }}</CardTitle>
                                <p class="text-sm text-muted-foreground">{{ provider.user?.name }}</p>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <p class="mb-4 line-clamp-2 text-sm text-muted-foreground">
                            {{ provider.bio }}
                        </p>

                        <div class="mb-3 flex items-center gap-2">
                            <Badge variant="secondary">{{ typeLabel(provider.type) }}</Badge>
                            <div v-if="provider.rating > 0" class="flex items-center gap-1">
                                <Star class="w-4 h-4 fill-yellow-400 text-yellow-400" />
                                <span class="text-sm">{{ provider.rating }}</span>
                            </div>
                        </div>

                        <div v-if="provider.services.length" class="mb-4 space-y-2">
                            <h4 class="text-sm font-medium">Servicios</h4>
                            <div class="space-y-1">
                                <div
                                    v-for="service in provider.services.slice(0, 3)"
                                    :key="service.name"
                                    class="flex justify-between text-sm"
                                >
                                    <span>{{ service.name }}</span>
                                    <span class="font-medium">{{ service.price }} €</span>
                                </div>
                            </div>
                        </div>

                        <Button as-child class="w-full" variant="outline">
                            <Link :href="route('providers.show', provider.id)">Ver ficha</Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>
    </WebLayout>
</template>
