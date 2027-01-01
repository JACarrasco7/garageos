<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { MailCheck } from 'lucide-vue-next'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { Button } from '@/Components/ui/button'

defineProps<{
  label: string
}>()
</script>

<template>
  <Head title="Correos dados de baja" />

  <PublicLayout>
    <div class="mx-auto max-w-xl space-y-4 px-4 py-10">
      <div class="flex items-center gap-3">
        <MailCheck class="h-6 w-6 text-primary" aria-hidden="true" />
        <h1 class="text-2xl font-bold">Ya no recibirás más correos</h1>
      </div>
      <p class="text-sm text-muted-foreground">
        Hemos dado de baja los avisos por correo de {{ label }}. Puedes volver a activarlos cuando quieras en Configuración.
      </p>
      <div class="flex flex-wrap gap-2">
        <Button as-child>
          <Link :href="route('profile.edit')">Ir a Configuración</Link>
        </Button>
        <Button as-child variant="outline">
          <Link :href="route('home')">Volver al inicio</Link>
        </Button>
      </div>
    </div>
  </PublicLayout>
</template>
