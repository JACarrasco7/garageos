<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Wrench } from 'lucide-vue-next';
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue';
import MobileHeader from '@/Components/mobile/MobileHeader.vue';
import MobileCard from '@/Components/mobile/MobileCard.vue';
import JobPhotos from '@/Components/JobPhotos.vue';
import MobileFab from '@/Components/mobile/MobileFab.vue';
import { maintenanceTypes } from '@/lib/maintenance';
import { euros, formatDate, formatKm } from '@/lib/format';

interface MaintenanceEntry {
  id: number;
  type: string;
  title: string;
  service_date: string;
  cost: string | null;
  km_at_service: number;
  document_id: number | null;
  photos: { id: number }[];
}

defineProps<{
  vehicle: { id: number; plate: string; brand: string; model: string };
  entries: MaintenanceEntry[];
}>();

const remove = (entry: MaintenanceEntry) => {
  const invoice = entry.document_id || entry.photos.length ? ' También se borran su factura y sus fotos.' : '';
  if (window.confirm(`¿Borrar «${entry.title}»?${invoice}`)) {
    router.delete(route('mobile.maintenance.destroy', entry.id), { preserveScroll: true });
  }
};
</script>

<template>
  <Head :title="`Mantenimiento de ${vehicle.brand} ${vehicle.model}`" />

  <AppMobileLayout>
    <MobileHeader title="Mantenimiento" show-back @back="router.visit(route('mobile.vehicles.show', vehicle.id))" />

    <div class="space-y-3 p-4">
      <p class="text-sm text-muted-foreground">{{ vehicle.brand }} {{ vehicle.model }} · {{ vehicle.plate }}</p>
      <Link :href="route('maintenance.bulk', vehicle.id)" class="inline-block text-sm text-primary underline">Pasar trabajos antiguos de golpe</Link>

      <div v-if="!entries.length" class="py-10 text-center">
        <Wrench class="mx-auto mb-3 h-10 w-10 text-muted-foreground" />
        <h3 class="font-medium text-foreground">No hay nada apuntado</h3>
        <p class="text-sm text-muted-foreground">Empieza por el último cambio de aceite.</p>
      </div>

      <MobileCard v-for="entry in entries" :key="entry.id" class="p-4">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="text-xs text-muted-foreground">{{ maintenanceTypes[entry.type] ?? entry.type }}</p>
            <h4 class="font-medium text-foreground">{{ entry.title }}</h4>
            <p class="text-sm text-muted-foreground">{{ formatDate(entry.service_date) }} · {{ formatKm(entry.km_at_service) }}</p>
          </div>
          <p v-if="entry.cost" class="font-medium tabular-nums text-foreground">{{ euros(entry.cost) }}</p>
        </div>
        <JobPhotos :urls="entry.photos.map((photo) => route('maintenance.photo', photo.id))" :title="entry.title" />
        <div class="mt-3 flex gap-5 text-sm">
          <a v-if="entry.document_id" :href="route('maintenance.invoice', entry.id)" target="_blank" rel="noopener" class="text-primary underline">
            Factura
          </a>
          <Link :href="route('mobile.maintenance.edit', entry.id)" class="underline">Editar</Link>
          <button type="button" class="underline" @click="remove(entry)">Borrar</button>
        </div>
      </MobileCard>
    </div>

    <MobileFab :href="route('mobile.maintenance.create', vehicle.id)" />
  </AppMobileLayout>
</template>
