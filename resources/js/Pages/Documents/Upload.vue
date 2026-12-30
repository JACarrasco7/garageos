<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import DocumentForm from '@/Components/DocumentForm.vue'
import { Button } from '@/Components/ui/button'

defineProps<{ vehicle: { id: number; brand: string; model: string }; documentReaderAvailable?: boolean }>()
</script>

<template>
  <Head title="Subir documento" />

  <WebLayout>
    <template #header>{{ vehicle.brand }} {{ vehicle.model }}</template>

    <div class="mx-auto max-w-2xl space-y-4">
      <div v-if="documentReaderAvailable" class="flex justify-end">
        <Button as-child variant="outline" size="sm">
          <Link :href="route('documents.read.create', vehicle.id)">Leer documento con IA</Link>
        </Button>
      </div>

      <PageCard title="Subir documento">
        <DocumentForm :vehicle-id="vehicle.id" />
      </PageCard>
    </div>
  </WebLayout>
</template>
