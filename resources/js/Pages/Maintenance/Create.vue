<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import MaintenanceForm from '@/Components/MaintenanceForm.vue'

type FormProps = InstanceType<typeof MaintenanceForm>['$props']

defineProps<{
  vehicle: FormProps['vehicle'] & { brand: string; model: string }
  entry?: FormProps['entry']
  workshops?: FormProps['workshops']
  issues?: FormProps['issues']
  initial?: FormProps['initial']
}>()
</script>

<template>
  <Head :title="entry ? 'Editar el trabajo' : 'Apuntar un trabajo'" />

  <WebLayout>
    <template #header>{{ vehicle.brand }} {{ vehicle.model }}</template>

    <div class="mx-auto max-w-2xl">
      <PageCard :title="entry ? 'Editar el trabajo' : 'Apuntar un trabajo'">
        <MaintenanceForm :vehicle="vehicle" :entry="entry" :workshops="workshops" :issues="issues" :initial="initial" />
      </PageCard>
    </div>
  </WebLayout>
</template>
