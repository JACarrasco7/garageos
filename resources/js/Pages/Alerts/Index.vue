<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Button } from '@/Components/ui/button';
import WebLayout from '@/layouts/WebLayout.vue';
import Card from '@/Components/ui/card/Card.vue';
import CardHeader from '@/Components/ui/card/CardHeader.vue';
import CardTitle from '@/Components/ui/card/CardTitle.vue';
import CardContent from '@/Components/ui/card/CardContent.vue';
import { Bell, CheckCircle, AlertTriangle } from 'lucide-vue-next';
import Badge from '@/Components/ui/badge/Badge.vue';
import { cn } from '@/lib/utils';
import UpcomingAlerts from '@/Components/UpcomingAlerts.vue';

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

    <Card class="border-border bg-card">
      <CardHeader>
        <CardTitle class="text-lg font-semibold tracking-tight text-foreground">
          Avisos recibidos
        </CardTitle>
        <Button v-if="unread > 0" size="sm" variant="outline" class="self-start" @click="markAllRead">
          Marcar todos como leídos
        </Button>
      </CardHeader>
      <CardContent>
        <div v-if="!alerts?.data?.length" class="py-12 text-center">
          <Bell class="mx-auto h-10 w-10 text-muted-foreground" />
          <p class="mt-3 text-sm text-muted-foreground">Ninguno por ahora. Te escribimos cuando se acerque algo de lo de arriba.</p>
        </div>

        <div v-else class="space-y-3">
          <div
            v-for="alert in alerts.data"
            :key="alert.id"
            :class="cn(
              'group flex items-start gap-3 rounded-xl border p-4 transition-all duration-300',
              alert.read_at
                ? 'border-border/50 bg-muted/30 opacity-60'
                : 'border-primary/30 bg-primary/5'
            )"
          >
            <div
              :class="cn(
                'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-transform duration-300 group-hover:scale-105',
                alert.read_at ? 'bg-muted/50 text-muted-foreground' : 'bg-primary/10 text-primary'
              )"
            >
              <AlertTriangle v-if="!alert.read_at" class="h-5 w-5" />
              <CheckCircle v-else class="h-5 w-5" />
            </div>
            <div class="flex-1 space-y-1">
              <div class="flex items-start justify-between gap-2">
                <p class="text-sm font-semibold transition-colors" :class="alert.read_at ? 'text-muted-foreground' : 'text-foreground'">
                  {{ alert.title }}
                </p>
                <Badge v-if="!alert.read_at" variant="default" class="shrink-0">
                  Nueva
                </Badge>
              </div>
              <p class="text-xs text-muted-foreground">
                {{ alert.body }}
              </p>
              <p class="text-[10px] uppercase tracking-wider text-muted-foreground/60">
                {{ new Date(alert.created_at).toLocaleDateString('es-ES', {
                  day: '2-digit',
                  month: 'short',
                  year: 'numeric',
                }) }}
              </p>
              <Link v-if="alert.data?.url" :href="alert.data.url" class="mr-3 text-xs text-primary underline">Abrir</Link>
              <button v-if="!alert.read_at" type="button" class="text-xs text-primary underline" @click="markRead(alert.id)">
                Marcar como leído
              </button>
            </div>
          </div>
        </div>

        <nav v-if="(alerts?.links?.length ?? 0) > 3" class="mt-6 flex flex-wrap gap-2" aria-label="Páginas">
          <template v-for="(link, index) in alerts!.links" :key="index">
            <Link
              v-if="link.url"
              :href="link.url"
              preserve-scroll
              class="rounded-md border px-3 py-1 text-sm"
              :class="link.active ? 'bg-primary text-primary-foreground' : 'text-foreground'"
              v-html="link.label"
            />
          </template>
        </nav>
      </CardContent>
    </Card>
    </div>
  </WebLayout>
</template>
