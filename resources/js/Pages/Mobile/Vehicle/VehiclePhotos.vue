<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import MobileHeader from '@/Components/mobile/MobileHeader.vue'
import VehiclePhotoGallery from '@/Components/VehiclePhotoGallery.vue'
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue'

defineProps<{
  vehicle: { id: number; brand: string; model: string }
  photos: InstanceType<typeof VehiclePhotoGallery>['$props']['photos']
  categories: InstanceType<typeof VehiclePhotoGallery>['$props']['categories']
}>()
</script>

<template>
  <Head title="Fotos" />
  <AppMobileLayout>
    <MobileHeader title="Fotos" show-back @back="router.visit(route('mobile.vehicles.show', vehicle.id))" />
    <div class="p-4">
      <VehiclePhotoGallery :vehicle-id="vehicle.id" :photos="photos" :categories="categories" />
    </div>
  </AppMobileLayout>
</template>
