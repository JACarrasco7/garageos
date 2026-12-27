<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Car, Users } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'

const props = defineProps<{
  invite: {
    token: string
    vehicle: { brand: string; model: string; year: number }
    owner: string | null
    expires_at: string
  } | null
  message: string | null
}>()

const form = useForm({})

const accept = () => {
  if (props.invite) {
    form.post(route('shared.invites.accept', props.invite.token))
  }
}
</script>

<template>
  <Head title="Invitación a un coche compartido" />

  <WebLayout>
    <template #header>Compartidos conmigo</template>

    <div class="mx-auto max-w-xl space-y-6">
      <div v-if="props.invite" class="space-y-5 rounded-xl border border-border bg-card p-6">
        <div class="flex items-center gap-3">
          <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-muted">
            <Car class="h-6 w-6 text-muted-foreground" />
          </span>
          <div class="min-w-0">
            <p class="text-sm text-muted-foreground">Te invitan a compartir este coche</p>
            <h1 class="text-2xl font-bold">{{ props.invite.vehicle.brand }} {{ props.invite.vehicle.model }}</h1>
            <p class="text-sm text-muted-foreground">{{ props.invite.vehicle.year }}</p>
          </div>
        </div>

        <p class="text-sm">
          <Users class="mr-1 inline h-4 w-4" />
          <template v-if="props.invite.owner">{{ props.invite.owner }} te enseña su coche.</template>
          <template v-else>Alguien de casa te enseña su coche.</template>
          Podrás ver la ficha y apuntar kilómetros, mantenimientos y averías, y salir cuando quieras.
        </p>

        <p class="text-sm text-muted-foreground">El enlace caduca el {{ formatDate(props.invite.expires_at) }} y solo se puede usar una vez.</p>

        <div class="flex flex-wrap gap-2">
          <Button type="button" :disabled="form.processing" @click="accept">
            {{ form.processing ? 'Aceptando…' : 'Aceptar y ver el coche' }}
          </Button>
          <Button as-child variant="outline">
            <Link :href="route('vehicles.index')">Ahora no</Link>
          </Button>
        </div>
      </div>

      <div v-else class="space-y-4 rounded-xl border border-border bg-card p-6">
        <h1 class="text-xl font-semibold">No se puede usar este enlace</h1>
        <p class="text-sm text-muted-foreground">{{ props.message }}</p>
        <Button as-child variant="outline" size="sm">
          <Link :href="route('vehicles.index')"><ArrowLeft class="h-4 w-4" /> Volver a Mis coches</Link>
        </Button>
      </div>
    </div>
  </WebLayout>
</template>
