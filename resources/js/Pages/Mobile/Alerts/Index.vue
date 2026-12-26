<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue';
import MobileHeader from '@/Components/mobile/MobileHeader.vue';
import MobileCard from '@/Components/mobile/MobileCard.vue';
import UpcomingAlerts from '@/Components/UpcomingAlerts.vue';
import { Button } from '@/Components/ui/button';

interface VehicleNotification {
  id: number;
  title: string;
  body: string;
  read_at: string | null;
  created_at: string;
  data: { url?: string } | null;
}

defineProps<{
  alerts: VehicleNotification[];
  unread: number;
  upcoming: InstanceType<typeof UpcomingAlerts>['$props']['items'];
}>();

const markRead = (id: number) => router.post(route('alerts.read', id), {}, { preserveScroll: true });
const markAllRead = () => router.post(route('alerts.read-all'), {}, { preserveScroll: true });
</script>

<template>
  <Head title="Avisos" />

  <AppMobileLayout>
    <MobileHeader title="Avisos" />

    <div class="space-y-4 p-4">
      <UpcomingAlerts :items="upcoming" mobile />

      <Button v-if="unread > 0" size="sm" variant="outline" @click="markAllRead">Marcar todos como leídos</Button>

      <h2 v-if="alerts.length" class="pt-2 text-lg font-semibold">Avisos recibidos</h2>
      <MobileCard v-for="alert in alerts" :key="alert.id" :class="alert.read_at ? 'p-4 opacity-60' : 'p-4'">
        <h4 class="font-medium text-foreground">{{ alert.title }}</h4>
        <p class="text-sm text-muted-foreground">{{ alert.body }}</p>
        <div class="mt-1 flex items-center justify-between gap-3 text-xs text-muted-foreground">
          <span>{{ new Date(alert.created_at).toLocaleDateString('es-ES') }}</span>
          <Link v-if="alert.data?.url" :href="alert.data.url" class="text-primary underline">Abrir</Link>
          <button v-if="!alert.read_at" type="button" class="text-primary underline" @click="markRead(alert.id)">
            Marcar como leído
          </button>
        </div>
      </MobileCard>
    </div>
  </AppMobileLayout>
</template>
