<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import HistoryRow from '@/Components/HistoryRow.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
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
            <p class="text-[15px] text-muted-foreground">
                Talleres y negocios que se han dado de alta. Si buscas un taller para tu coche, míralos en Talleres.
            </p>

            <BigButton :href="route('providers.create')">Darme de alta como proveedor</BigButton>

            <div v-if="!props.providers.data.length" class="rounded-[10px] border border-border bg-card">
                <EmptyState
                    :icon="Store"
                    title="Todavía no hay proveedores"
                    description="Cuando un taller o negocio se dé de alta, saldrá aquí. Si lo que buscas es un taller para tu coche, entra en Talleres."
                >
                    <template #action>
                        <Button as-child class="min-h-11">
                            <Link :href="route('workshops.public')">Ir a Talleres</Link>
                        </Button>
                    </template>
                </EmptyState>
            </div>

            <div v-else class="rounded-[10px] border border-border bg-card px-4">
                <ul>
                    <HistoryRow
                        v-for="provider in props.providers.data"
                        :key="provider.id"
                        :title="provider.business_name"
                        :note="provider.bio"
                        :href="route('providers.show', provider.id)"
                    >
                        <template #actions>
                            <Badge variant="secondary">{{ typeLabel(provider.type) }}</Badge>
                            <span v-if="provider.rating > 0" class="flex items-center gap-1 text-[15px] text-foreground">
                                <Star class="h-4 w-4" aria-hidden="true" />
                                {{ provider.rating }}
                            </span>
                        </template>
                    </HistoryRow>
                </ul>
            </div>
        </div>
    </WebLayout>
</template>
