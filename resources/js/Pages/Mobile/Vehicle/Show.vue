<script setup lang="ts">
import { fuelTypes } from '@/lib/vehicle'
import { Head, Link, router } from '@inertiajs/vue3';
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue';
import MobileHeader from '@/Components/mobile/MobileHeader.vue';
import MobileCard from '@/Components/mobile/MobileCard.vue';
import KmPanel from '@/Components/KmPanel.vue';
import VehicleAlerts from '@/Components/VehicleAlerts.vue';
import { Edit, FileText, Wallet, Wrench } from 'lucide-vue-next';
import { formatKm } from '@/lib/format';

interface VehicleSpec {
  engine_cc?: number;
  power_hp?: number;
  torque_nm?: number;
  transmission?: string;
  drive?: string;
  doors?: number;
  seats?: number;
}

interface Garage {
  id: number;
  name: string;
}

interface Photo {
  id: number;
  url: string;
}

interface Vehicle {
  id: number;
  garage_id: number;
  plate: string;
  vin?: string;
  brand: string;
  model: string;
  year: number;
  fuel_type: string;
  color?: string;
  current_km: number;
  is_active: boolean;
  specs?: VehicleSpec;
  garage: Garage;
  photos?: Photo[];
}

const props = defineProps<{
  vehicle: Vehicle;
  alertPanel: InstanceType<typeof VehicleAlerts>['$props']['panel'];
  kmTimeline: InstanceType<typeof KmPanel>['$props']['timeline'];
}>();

const links = [
  { label: 'Mantenimiento', href: route('mobile.maintenance.index', props.vehicle.id), icon: Wrench },
  { label: 'Documentos', href: route('mobile.documents.index', props.vehicle.id), icon: FileText },
  { label: 'Gastos', href: route('expenses.index', props.vehicle.id), icon: Wallet },
];
</script>

<template>
  <Head :title="vehicle.brand" />

  <AppMobileLayout>
    <MobileHeader :title="vehicle.brand" show-back @back="router.visit(route('mobile.vehicles.index'))" />

    <div class="p-4 space-y-4">
      <MobileCard class="p-4">
        <div class="flex items-start justify-between">
          <div class="flex-1">
            <h2 class="text-xl font-bold text-foreground">
              {{ vehicle.brand }} {{ vehicle.model }}
            </h2>
            <p class="text-sm text-muted-foreground">{{ vehicle.plate }}</p>
            <p class="text-xs text-muted-foreground mt-1">{{ vehicle.garage.name }}</p>
          </div>
          <div class="flex items-center gap-2">
            <Link
              :href="route('vehicles.edit', vehicle.id)"
              class="p-2 rounded-lg hover:bg-accent"
            >
              <Edit class="h-4 w-4" />
            </Link>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4 mt-4">
          <div>
            <p class="text-xs text-muted-foreground">Año</p>
            <p class="font-medium">{{ vehicle.year }}</p>
          </div>
          <div>
            <p class="text-xs text-muted-foreground">Combustible</p>
            <p class="font-medium">{{ fuelTypes[vehicle.fuel_type] ?? vehicle.fuel_type }}</p>
          </div>
          <div>
            <p class="text-xs text-muted-foreground">Km actuales</p>
            <p class="font-medium">{{ formatKm(vehicle.current_km) }}</p>
          </div>
          <div>
            <p class="text-xs text-muted-foreground">Estado</p>
            <p :class="vehicle.is_active ? 'text-green-600' : 'text-muted-foreground'">
              {{ vehicle.is_active ? 'Activo' : 'Inactivo' }}
            </p>
          </div>
        </div>
      </MobileCard>

      <MobileCard v-if="vehicle.specs" class="p-4">
        <h3 class="font-semibold text-foreground mb-3">Ficha técnica</h3>
        <div class="grid grid-cols-2 gap-3 text-sm">
          <div v-if="vehicle.specs.engine_cc">
            <p class="text-xs text-muted-foreground">Cilindrada</p>
            <p class="font-medium">{{ vehicle.specs.engine_cc }} cc</p>
          </div>
          <div v-if="vehicle.specs.power_hp">
            <p class="text-xs text-muted-foreground">Potencia</p>
            <p class="font-medium">{{ vehicle.specs.power_hp }} CV</p>
          </div>
          <div v-if="vehicle.specs.torque_nm">
            <p class="text-xs text-muted-foreground">Par motor</p>
            <p class="font-medium">{{ vehicle.specs.torque_nm }} Nm</p>
          </div>
          <div v-if="vehicle.specs.transmission">
            <p class="text-xs text-muted-foreground">Transmisión</p>
            <p class="font-medium">{{ vehicle.specs.transmission }}</p>
          </div>
        </div>
      </MobileCard>

      <Link
        :href="route('mobile.maintenance.create', vehicle.id)"
        class="flex items-center justify-center rounded-xl bg-primary px-4 py-3 font-medium text-primary-foreground"
      >
        Apuntar un trabajo
      </Link>

      <div class="grid grid-cols-3 gap-3">
        <Link
          v-for="item in links"
          :key="item.label"
          :href="item.href"
          class="flex flex-col items-center gap-2 rounded-2xl border bg-card p-4 text-center text-xs font-medium text-foreground"
        >
          <component :is="item.icon" class="h-5 w-5 text-primary" />
          {{ item.label }}
        </Link>
      </div>

      <MobileCard class="p-4">
        <h3 class="font-semibold text-foreground mb-3">Avisos</h3>
        <VehicleAlerts :panel="alertPanel" />
      </MobileCard>

      <MobileCard class="p-4">
        <h3 class="font-semibold text-foreground mb-3">Kilómetros</h3>
        <KmPanel :vehicle-id="vehicle.id" :timeline="kmTimeline" />
      </MobileCard>

      <Link :href="`${route('vehicles.show', vehicle.id)}#share`" class="block">
        <MobileCard class="p-4">
          <h3 class="font-semibold text-foreground">Compartir o traspasar</h3>
          <p class="text-sm text-muted-foreground">Enlace y QR para compradores, informe en PDF y cambio de dueño</p>
        </MobileCard>
      </Link>

      <Link :href="route('mobile.vehicles.photos', vehicle.id)" class="block">
        <MobileCard class="p-4">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="font-semibold text-foreground">Fotos del vehículo</h3>
              <p class="text-sm text-muted-foreground">
                {{ vehicle.photos?.length || 0 }} foto(s)
              </p>
            </div>
            <div class="flex -space-x-2">
              <img
                v-for="(photo, index) in (vehicle.photos || []).slice(0, 3)"
                :key="photo.id"
                :src="photo.url"
                class="w-10 h-10 rounded-full border-2 border-background object-cover"
                :style="{ zIndex: 10 - index }"
              />
              <div
                v-if="(vehicle.photos?.length || 0) > 3"
                class="w-10 h-10 rounded-full border-2 border-background bg-muted flex items-center justify-center text-xs font-medium"
                :style="{ zIndex: 7 }"
              >
                +{{ (vehicle.photos?.length || 0) - 3 }}
              </div>
            </div>
          </div>
        </MobileCard>
      </Link>
    </div>
  </AppMobileLayout>
</template>
