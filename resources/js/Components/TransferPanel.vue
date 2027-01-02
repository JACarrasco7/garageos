<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

const props = defineProps<{
  vehicleId: number
  transfer: { url: string; include_invoices: boolean; show_open_issues: boolean; expires_at: string } | null
}>()

const includeInvoices = ref(false)
const showOpenIssues = ref(false)
const copied = ref(false)
const { prompt } = useConfirm()

const create = () =>
  router.post(
    route('vehicles.transfer.store', props.vehicleId),
    { include_invoices: includeInvoices.value, show_open_issues: showOpenIssues.value },
    { preserveScroll: true, preserveState: true },
  )

const cancel = () =>
  router.delete(route('vehicles.transfer.destroy', props.vehicleId), { preserveScroll: true, preserveState: true })

const copy = async () => {
  try {
    await navigator.clipboard.writeText(props.transfer!.url)
    copied.value = true
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    prompt({ title: 'Copia el enlace', text: props.transfer!.url })
  }
}
</script>

<template>
  <div class="space-y-4 text-sm">
    <template v-if="transfer">
      <p>
        Manda este enlace <strong>solo al comprador</strong>. Cuando lo acepte con su cuenta, el coche pasa a su garaje y deja de
        estar en el tuyo. Vale hasta el {{ formatDate(transfer.expires_at) }}.
      </p>
      <p class="break-all rounded-lg bg-muted p-3">{{ transfer.url }}</p>
      <p class="text-muted-foreground">{{ transfer.include_invoices ? 'Incluye las facturas.' : 'No incluye las facturas.' }}</p>
      <p class="text-muted-foreground">
        {{ transfer.show_open_issues ? 'El comprador verá las averías abiertas antes de aceptar.' : 'No se enseñan las averías abiertas.' }}
      </p>
      <div class="flex flex-wrap gap-2">
        <Button size="sm" @click="copy">{{ copied ? 'Copiado' : 'Copiar enlace' }}</Button>
        <Button size="sm" variant="outline" @click="cancel">Cancelar traspaso</Button>
      </div>
    </template>

    <template v-else>
      <p>Pásale el coche al nuevo dueño con todo su historial, para que no empiece de cero.</p>
      <ul class="list-disc space-y-1 pl-5 text-muted-foreground">
        <li>Recibe la ficha, las fotos, la ITV, los km y los mantenimientos.</li>
        <li>
          Al aceptar se borran para siempre tus gastos, tus notas, lo que pagaste, el seguro y los demás documentos.
          <a :href="route('data-export.index')" class="text-primary underline">Descarga antes una copia</a> si los quieres guardar.
        </li>
      </ul>
      <label class="flex items-start gap-2">
        <input v-model="includeInvoices" type="checkbox" class="mt-1" />
        <span>
          Entregar también las facturas y lo que costó cada trabajo
          <span class="block text-muted-foreground">Llevan tus datos. Si no lo marcas, se borran al aceptar el traspaso.</span>
        </span>
      </label>
      <label class="flex items-start gap-2">
        <input v-model="showOpenIssues" type="checkbox" class="mt-1" />
        <span>
          Enseñar las averías abiertas
          <span class="block text-muted-foreground">
            El comprador las verá antes de aceptar y pasarán a su nombre sin fotos ni notas. Si no lo marcas, se borran al aceptar.
          </span>
        </span>
      </label>
      <Button size="sm" @click="create">Crear enlace de traspaso</Button>
    </template>
  </div>
</template>
