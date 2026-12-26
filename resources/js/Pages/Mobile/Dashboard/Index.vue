<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import HomeSummary from '@/Components/HomeSummary.vue'
import MobileHeader from '@/Components/mobile/MobileHeader.vue'
import AppMobileLayout from '@/layouts/mobile/AppMobileLayout.vue'

type Summary = InstanceType<typeof HomeSummary>['$props']

defineProps<{
  vehicles: Summary['vehicles']
  due: Summary['due']
  firstSteps: Summary['firstSteps']
}>()
</script>

<template>
  <Head title="Inicio" />

  <AppMobileLayout>
    <MobileHeader title="GarageOS" />

    <div class="p-4">
      <HomeSummary :vehicles="vehicles" :due="due" :first-steps="firstSteps" mobile />
    </div>
  </AppMobileLayout>
</template>
