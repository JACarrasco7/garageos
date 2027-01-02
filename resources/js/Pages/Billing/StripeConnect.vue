<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
</script>

<template>
  <Head title="Conectar cuenta de pago" />

  <WebLayout>
    <template #header>Conectar cuenta de pago</template>

    <div class="mx-auto max-w-3xl">
      <PageCard title="Cuenta de cobro">
        <p class="pt-4 text-sm text-muted-foreground">Los cobros entre usuarios todavía no están disponibles.</p>
      </PageCard>
    </div>
  </WebLayout>
</template>
