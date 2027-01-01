<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { MailCheck, MailX } from 'lucide-vue-next'
import PublicLayout from '@/layouts/PublicLayout.vue'
import { Button } from '@/Components/ui/button'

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
    <div class="mx-auto max-w-xl space-y-4 px-4 py-10">
      <div class="flex items-center gap-3">
        <component :is="props.done ? MailCheck : MailX" class="h-6 w-6 shrink-0 text-primary" aria-hidden="true" />
        <h1 class="text-2xl font-bold">{{ props.done ? 'Ya no recibirás más correos' : '¿Dejar de recibir estos correos?' }}</h1>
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
        <form @submit.prevent="unsubscribe">
          <Button type="submit" :disabled="form.processing">Dejar de recibirlos</Button>
        </form>
      </template>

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
