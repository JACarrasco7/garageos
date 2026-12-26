<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import VehiclePhotoGallery from '@/Components/VehiclePhotoGallery.vue'
import WebLayout from '@/layouts/WebLayout.vue'

defineProps<{
  vehicle: { id: number; brand: string; model: string }
  photos: InstanceType<typeof VehiclePhotoGallery>['$props']['photos']
  categories: InstanceType<typeof VehiclePhotoGallery>['$props']['categories']
}>()
</script>

<template>
  <Head title="Fotos" />
  <WebLayout>
    <template #header>Fotos · {{ vehicle.brand }} {{ vehicle.model }}</template>
    <div class="mx-auto max-w-4xl space-y-4">
      <Link :href="route('vehicles.show', vehicle.id)" class="inline-block text-sm text-primary underline">Volver a la ficha</Link>
      <VehiclePhotoGallery :vehicle-id="vehicle.id" :photos="photos" :categories="categories" />
    </div>
  </WebLayout>
</template>
