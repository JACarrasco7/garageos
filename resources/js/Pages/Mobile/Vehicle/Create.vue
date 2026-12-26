<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue'
import MobileCard from '@/Components/mobile/MobileCard.vue'
import MobileHeader from '@/Components/mobile/MobileHeader.vue'
import VehicleForm from '@/Components/VehicleForm.vue'

defineProps<{ garages: { id: number; name: string }[] }>()
</script>

<template>
  <Head title="Añadir un coche" />

  <AppMobileLayout>
    <MobileHeader title="Añadir un coche" :show-back="true" @back="router.visit(route('mobile.vehicles.index'))" />

    <div class="p-4">
      <MobileCard class="p-4">
        <VehicleForm :garages="garages" :cancel-url="route('mobile.vehicles.index')" />
      </MobileCard>
    </div>
  </AppMobileLayout>
</template>
