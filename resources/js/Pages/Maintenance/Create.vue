<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import MaintenanceForm from '@/Components/MaintenanceForm.vue'

type FormProps = InstanceType<typeof MaintenanceForm>['$props']

defineProps<{
  vehicle: FormProps['vehicle'] & { brand: string; model: string }
  entry?: FormProps['entry']
}>()
</script>

<template>
  <Head :title="entry ? 'Editar mantenimiento' : 'Añadir mantenimiento'" />

  <WebLayout>
    <template #header>{{ vehicle.brand }} {{ vehicle.model }}</template>

    <div class="mx-auto max-w-2xl">
      <PageCard :title="entry ? 'Editar mantenimiento' : 'Añadir mantenimiento'">
        <MaintenanceForm :vehicle="vehicle" :entry="entry" />
      </PageCard>
    </div>
  </WebLayout>
</template>
