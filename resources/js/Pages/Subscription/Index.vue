<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { Check } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import { Button } from '@/Components/ui/button'
import { euros } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

defineProps<{
  plans: { id: string; name: string; price: number; vehicle_limit: number | null; can_sell: boolean; available: boolean }[]
  current: string
  subscribed: boolean
  onGracePeriod: boolean
}>()

const { confirm } = useConfirm()

const cancel = async () => {
  const confirmed = await confirm({
    title: 'Cancelar suscripción',
    message: 'Seguirás teniendo el plan hasta que acabe el periodo pagado. ¿Cancelar la suscripción?',
    confirmLabel: 'Cancelar suscripción',
    destructive: true,
  })
  if (!confirmed) return
  router.post(route('subscription.cancel'))
}
</script>

<template>
  <Head title="Planes" />

  <WebLayout>
    <template #header>Planes</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <p class="max-w-prose text-muted-foreground">
        El historial, las facturas, los avisos, el enlace para compradores, el foro y las rutas están en todos los planes. Cambia esto:
      </p>

      <ul class="grid gap-4 md:grid-cols-3">
        <li
          v-for="plan in plans"
          :key="plan.id"
          class="flex flex-col rounded-xl border bg-card p-5"
          :class="plan.id === current ? 'border-primary' : 'border-border'"
        >
          <h2 class="text-lg font-semibold">{{ plan.name }}</h2>
          <p class="mt-1"><span class="text-2xl font-semibold tabular-nums">{{ euros(plan.price / 100) }}</span> <span class="text-sm text-muted-foreground">al mes</span></p>
          <ul class="my-5 flex-1 space-y-2 text-sm">
            <li class="flex gap-2">
              <Check class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              {{ plan.vehicle_limit ? `Hasta ${plan.vehicle_limit} coches` : 'Coches sin límite' }}
            </li>
            <li class="flex gap-2">
              <Check v-if="plan.can_sell" class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
              <span v-else class="w-4 text-center text-muted-foreground" aria-hidden="true">–</span>
              <span :class="{ 'text-muted-foreground': !plan.can_sell }">
                {{ plan.can_sell ? 'Anunciar tus coches en el mercado' : 'Sin anuncios en el mercado' }}
              </span>
            </li>
          </ul>
          <p v-if="plan.id === current" class="py-2 text-center text-sm font-medium">Tu plan</p>
          <Button v-else-if="plan.available && !subscribed" as-child>
            <!-- El pago se abre en Stripe: tiene que ser una carga normal de página. -->
            <a :href="route('subscription.checkout', plan.id)">Elegir {{ plan.name }}</a>
          </Button>
          <p v-else-if="plan.price" class="py-2 text-center text-sm text-muted-foreground">
            {{ plan.available ? 'Cancela el actual para cambiar' : 'Todavía no se puede contratar' }}
          </p>
        </li>
      </ul>

      <div v-if="subscribed" class="flex flex-wrap items-center gap-3 text-sm">
        <template v-if="onGracePeriod">
          <p>Has cancelado: el plan sigue hasta que acabe el periodo pagado.</p>
          <Button size="sm" variant="outline" @click="router.post(route('subscription.resume'))">Reactivar</Button>
        </template>
        <Button v-else size="sm" variant="outline" @click="cancel">Cancelar suscripción</Button>
      </div>
    </div>
  </WebLayout>
</template>
