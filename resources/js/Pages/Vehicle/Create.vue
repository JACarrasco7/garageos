<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import VehicleForm from '@/Components/VehicleForm.vue'

defineProps<{ garages: { id: number; name: string }[]; lookupEnabled?: boolean }>()
</script>

<template>
  <Head title="Añadir un coche" />

  <WebLayout>
    <template #header>Añadir un coche</template>

    <PageCard title="Datos del coche" class="mx-auto max-w-2xl">
      <VehicleForm :garages="garages" :lookup-enabled="lookupEnabled" :cancel-url="route('vehicles.index')" />
    </PageCard>
  </WebLayout>
</template>
