<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import HomeSummary from '@/Components/HomeSummary.vue'
import WebLayout from '@/layouts/WebLayout.vue'

type Summary = InstanceType<typeof HomeSummary>['$props']

defineProps<{
  vehicles: Summary['vehicles']
  due: Summary['due']
  firstSteps: Summary['firstSteps']
}>()
</script>

<template>
  <Head title="Inicio" />

  <WebLayout>
    <template #header>Hola, {{ $page.props.auth.user?.name.split(' ')[0] }}</template>

    <div class="mx-auto max-w-4xl">
      <HomeSummary :vehicles="vehicles" :due="due" :first-steps="firstSteps" />
    </div>
  </WebLayout>
</template>
