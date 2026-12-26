<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue'
import MobileCard from '@/Components/mobile/MobileCard.vue'
import MobileHeader from '@/Components/mobile/MobileHeader.vue'
import DocumentForm from '@/Components/DocumentForm.vue'

defineProps<{ vehicle: { id: number; brand: string; model: string } }>()
</script>

<template>
  <Head title="Subir documento" />

  <AppMobileLayout>
    <MobileHeader title="Subir documento" :show-back="true" @back="router.visit(route('mobile.vehicles.show', vehicle.id))" />

    <div class="p-4">
      <MobileCard class="p-4">
        <DocumentForm :vehicle-id="vehicle.id" mobile />
      </MobileCard>
    </div>
  </AppMobileLayout>
</template>
