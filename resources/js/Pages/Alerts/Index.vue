<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Button } from '@/Components/ui/button';
import WebLayout from '@/layouts/WebLayout.vue';
import { Bell } from 'lucide-vue-next';
import Badge from '@/Components/ui/badge/Badge.vue';
import PageCard from '@/Components/PageCard.vue';
import UpcomingAlerts from '@/Components/UpcomingAlerts.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PaginationNav from '@/Components/PaginationNav.vue';

defineProps<{
    alerts?: {
        data: Array<{
            id: number;
            title: string;
            body: string;
            read_at: string | null;
            created_at: string;
            type: string;
            data: { url?: string } | null;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    unread: number;
    upcoming: InstanceType<typeof UpcomingAlerts>['$props']['items'];
}>();

const markRead = (id: number) => router.post(route('alerts.read', id), {}, { preserveScroll: true });
const markAllRead = () => router.post(route('alerts.read-all'), {}, { preserveScroll: true });
</script>

<template>
  <Head title="Avisos" />

  <WebLayout>
    <template #header>
      Avisos
    </template>

    <div class="mx-auto max-w-4xl space-y-6">
    <UpcomingAlerts :items="upcoming" />

    <PageCard title="Avisos recibidos">
      <div v-if="unread > 0" class="pb-4">
        <Button size="sm" variant="outline" class="min-h-11" @click="markAllRead">
          Marcar todos como leídos
        </Button>
      </div>

      <EmptyState
        v-if="!alerts?.data?.length"
        :icon="Bell"
        title="Ninguno por ahora"
        description="Te escribimos cuando se acerque algo de lo de arriba."
      />

      <ul v-else>
        <li
          v-for="alert in alerts.data"
          :key="alert.id"
          class="flex items-start gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0"
        >
          <span
            class="mt-[7px] h-2.5 w-2.5 shrink-0 rounded-full"
            :class="alert.read_at ? 'bg-muted-foreground' : 'bg-destructive'"
            aria-hidden="true"
          />
          <div class="min-w-0 flex-1 space-y-1">
            <div class="flex items-start justify-between gap-2">
              <p class="text-[17px] font-bold leading-snug" :class="alert.read_at ? 'text-muted-foreground' : 'text-foreground'">
                {{ alert.title }}
              </p>
              <Badge v-if="!alert.read_at" variant="default" class="shrink-0">
                Nueva
              </Badge>
            </div>
            <p class="text-[15px] text-muted-foreground">
              {{ alert.body }} ·
              {{ new Date(String(alert.created_at)).toLocaleDateString('es-ES', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
              }) }}
            </p>
            <div class="flex flex-wrap gap-x-4">
              <Link
                v-if="alert.data?.url"
                :href="alert.data.url"
                class="inline-flex min-h-11 items-center text-[15px] font-bold text-link underline"
              >
                Abrir
              </Link>
              <button
                v-if="!alert.read_at"
                type="button"
                class="inline-flex min-h-11 items-center text-[15px] font-bold text-link underline"
                @click="markRead(alert.id)"
              >
                Marcar como leído
              </button>
            </div>
          </div>
        </li>
      </ul>

      <PaginationNav :links="alerts?.links ?? []" />
    </PageCard>
    </div>
  </WebLayout>
</template>
