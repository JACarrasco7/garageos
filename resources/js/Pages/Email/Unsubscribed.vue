<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { MailCheck, MailX } from 'lucide-vue-next'
import PublicLayout from '@/layouts/PublicLayout.vue'
import BigButton from '@/Components/BigButton.vue'

const props = defineProps<{
  label: string
  confirmUrl: string
  done: boolean
}>()

const form = useForm({})

const unsubscribe = () => {
  form.post(props.confirmUrl, { preserveScroll: true })
}
</script>

<template>
  <Head title="Dejar de recibir correos" />

  <PublicLayout>
    <template #title>{{ props.done ? 'Ya no recibirás más correos' : '¿Dejar de recibir estos correos?' }}</template>

    <div class="mx-auto max-w-xl space-y-4 px-4 py-8">
      <div class="flex items-center gap-3 text-primary">
        <component :is="props.done ? MailCheck : MailX" class="h-6 w-6 shrink-0" aria-hidden="true" />
      </div>

      <template v-if="props.done">
        <p class="text-sm text-muted-foreground">
          No te enviaremos avisos por correo de {{ props.label }}. Puedes volver a activarlos cuando quieras en Configuración.
        </p>
      </template>

      <template v-else>
        <p class="text-sm text-muted-foreground">
          Has abierto el enlace para darte de baja de los avisos por correo de {{ props.label }}. Todavía no hemos cambiado nada:
          pulsa el botón para dejar de recibirlos. Los avisos dentro de la aplicación seguirán funcionando.
        </p>
        <form class="max-w-xs" @submit.prevent="unsubscribe">
          <BigButton type="submit" :disabled="form.processing">Dejar de recibirlos</BigButton>
        </form>
      </template>

      <div class="grid max-w-xs gap-3">
        <BigButton :href="route('profile.edit')">Ir a Configuración</BigButton>
        <BigButton :href="route('home')" variant="secondary">Volver al inicio</BigButton>
      </div>
    </div>
  </PublicLayout>
</template>
