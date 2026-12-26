<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import DocumentForm from '@/Components/DocumentForm.vue'

defineProps<{ vehicle: { id: number; brand: string; model: string } }>()
</script>

<template>
  <Head title="Subir documento" />

  <WebLayout>
    <template #header>{{ vehicle.brand }} {{ vehicle.model }}</template>

    <div class="mx-auto max-w-2xl">
      <PageCard title="Subir documento">
        <DocumentForm :vehicle-id="vehicle.id" />
      </PageCard>
    </div>
  </WebLayout>
</template>
