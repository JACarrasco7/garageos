<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue'
import MobileHeader from '@/Components/mobile/MobileHeader.vue'
import MaintenanceForm from '@/Components/MaintenanceForm.vue'

type FormProps = InstanceType<typeof MaintenanceForm>['$props']

defineProps<{
  vehicle: FormProps['vehicle']
  entry?: FormProps['entry']
  workshops?: FormProps['workshops']
}>()
</script>

<template>
  <Head :title="entry ? 'Editar mantenimiento' : 'Añadir mantenimiento'" />

  <AppMobileLayout>
    <MobileHeader
      :title="entry ? 'Editar mantenimiento' : 'Añadir mantenimiento'"
      show-back
      @back="router.visit(route('mobile.maintenance.index', vehicle.id))"
    />
    <div class="p-4">
      <MaintenanceForm :vehicle="vehicle" :entry="entry" :workshops="workshops" mobile />
    </div>
  </AppMobileLayout>
</template>
