<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import BigButton from '@/Components/BigButton.vue';
import PageCard from '@/Components/PageCard.vue';
import { Badge } from '@/Components/ui/badge';
import { Textarea } from '@/Components/ui/textarea';
import { Star, Shield } from 'lucide-vue-next';

const props = defineProps<{
    meta: { title: string; description: string };
    provider: {
        id: number;
        business_name: string;
        type: string;
        bio: string;
        rating: number;
        review_count: number;
        logo: string | null;
        is_verified: boolean;
        user: { name: string };
        services: Array<{ id: number; name: string; description: string; price: number; duration_minutes: number }>;
        availability: Array<{ day_of_week: number; start_time: string; end_time: string; is_available: boolean }>;
        reviews: Array<{ id: number; rating: number; comment: string; user: { name: string }; created_at: string }>;
    };
}>();

const form = useForm({
    rating: 0,
    comment: '',
    service_type: '',
});

const submitReview = () => {
    form.post(route('providers.reviews.store', props.provider.id));
};

const days = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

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
        <Link :href="route('providers.index')" class="inline-flex min-h-11 w-fit items-center text-[15px] text-link underline">
            Todas las empresas
        </Link>

        <div class="rounded-[10px] border border-border bg-card p-4">
            <div class="flex items-center gap-4">
                <img
                    v-if="provider.logo"
                    :src="provider.logo"
                    :alt="provider.business_name"
                    width="80"
                    height="80"
                    loading="lazy"
                    class="h-16 w-16 shrink-0 rounded-full object-cover"
                />
                <div class="min-w-0">
                    <h2 class="break-words text-[22px] font-extrabold leading-tight text-foreground">{{ provider.business_name }}</h2>
                    <p class="text-[15px] text-muted-foreground">{{ provider.user?.name }}</p>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <Badge variant="secondary">{{ typeLabel(provider.type) }}</Badge>
                <span v-if="provider.is_verified" class="flex items-center gap-1 text-[15px] font-bold text-link">
                    <Shield class="h-4 w-4" aria-hidden="true" />
                    Verificado
                </span>
                <span v-if="provider.rating > 0" class="flex items-center gap-1 text-[15px] text-foreground">
                    <Star class="h-4 w-4" aria-hidden="true" />
                    {{ provider.rating }} ({{ provider.review_count }} opiniones)
                </span>
            </div>
            <p class="mt-4 break-words text-[15px] text-muted-foreground">{{ provider.bio }}</p>
        </div>

        <PageCard title="Servicios">
            <ul v-if="provider.services.length">
                <li
                    v-for="service in provider.services"
                    :key="service.id"
                    class="flex items-start justify-between gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
                >
                    <div class="min-w-0">
                        <p class="text-[17px] font-bold leading-snug">{{ service.name }}</p>
                        <p class="text-[15px] text-muted-foreground">{{ service.description }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-[15px] font-bold tabular-nums">{{ service.price }} €</p>
                        <p class="text-[15px] text-muted-foreground">{{ service.duration_minutes }} min</p>
                    </div>
                </li>
            </ul>
            <p v-else class="text-[15px] text-muted-foreground">Todavía no ha publicado servicios.</p>
        </PageCard>

        <PageCard title="Horario">
            <ul>
                <li
                    v-for="day in 5"
                    :key="day"
                    class="flex min-h-11 items-center justify-between gap-3 border-t border-rule-soft py-2 first:border-t-2 first:border-rule first:pt-0"
                >
                    <span class="text-[15px] text-foreground">{{ days[day - 1] }}</span>
                    <span class="text-[15px] text-muted-foreground">
                        {{ provider.availability.find(a => a.day_of_week === day && a.is_available)
                            ? `${provider.availability.find(a => a.day_of_week === day && a.is_available)?.start_time.slice(0,5)} - ${provider.availability.find(a => a.day_of_week === day && a.is_available)?.end_time.slice(0,5)}`
                            : 'Cerrado' }}
                    </span>
                </li>
            </ul>
        </PageCard>

        <PageCard title="Opiniones">
            <p v-if="!provider.reviews.length" class="text-[15px] text-muted-foreground">Todavía no tiene opiniones.</p>
            <ul v-else>
                <li
                    v-for="review in provider.reviews"
                    :key="review.id"
                    class="border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
                >
                    <p class="flex flex-wrap items-center gap-2 text-[15px]">
                        <Star class="h-4 w-4" aria-hidden="true" />
                        <strong class="text-foreground">{{ review.rating }}/5</strong>
                        <span class="text-muted-foreground">por {{ review.user?.name }}</span>
                    </p>
                    <p class="mt-1 break-words text-[15px] text-muted-foreground">{{ review.comment }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ new Date(review.created_at).toLocaleDateString() }}
                    </p>
                </li>
            </ul>
        </PageCard>

        <PageCard title="Dejar tu opinión">
            <form class="space-y-4 pt-2" @submit.prevent="submitReview">
                <div class="space-y-1">
                    <label for="provider-rating" class="text-sm font-medium">Puntuación</label>
                    <select id="provider-rating" v-model="form.rating" class="h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="0">Selecciona...</option>
                        <option value="1">1 - Muy malo</option>
                        <option value="2">2 - Malo</option>
                        <option value="3">3 - Regular</option>
                        <option value="4">4 - Bueno</option>
                        <option value="5">5 - Excelente</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="provider-comment" class="text-sm font-medium">Comentario</label>
                    <Textarea id="provider-comment" v-model="form.comment" rows="3" />
                </div>
                <BigButton type="submit" :disabled="form.processing">
                    Enviar opinión
                </BigButton>
            </form>
        </PageCard>
        </div>
    </WebLayout>
</template>
