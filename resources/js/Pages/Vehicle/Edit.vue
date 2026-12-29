<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import VehicleForm from '@/Components/VehicleForm.vue'

defineProps<{
  vehicle: { id: number; brand: string; model: string }
  garages: { id: number; name: string }[]
  lookupEnabled?: boolean
}>()
</script>

<template>
  <Head title="Editar coche" />

  <WebLayout>
    <template #header>Editar {{ vehicle.brand }} {{ vehicle.model }}</template>

    <PageCard title="Datos del coche" class="mx-auto max-w-2xl">
      <VehicleForm :vehicle="vehicle" :garages="garages" :lookup-enabled="lookupEnabled" :cancel-url="route('vehicles.show', vehicle.id)" />
    </PageCard>
  </WebLayout>
</template>
