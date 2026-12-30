<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { ExternalLink, FileText } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { euros, formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

interface Document {
  id: number
  vehicle_id: number
  type: string
  title: string
  document_date: string | null
  expiry_date: string | null
  amount: number | string | null
}

interface Vehicle {
  id: number
  brand: string
  model: string
  plate: string
}

const props = defineProps<{
  vehicle?: Vehicle
  vehicles: Vehicle[]
  documents: Record<string, Document[]>
  documentReaderAvailable?: boolean
}>()

const documentLabels: Record<string, string> = {
  ficha: 'Fichas técnicas',
  factura: 'Facturas',
  itv: 'ITV',
  permiso: 'Permisos de circulación',
  seguro: 'Seguro',
  impuesto: 'Impuestos',
  otro: 'Otros',
}

const groups = computed(() => Object.entries(props.documents))
const single = computed(() => (props.vehicles.length === 1 ? props.vehicles[0] : null))
const vehicleName = (id: number) => {
  const vehicle = props.vehicles.find((item) => item.id === id)
  return vehicle ? `${vehicle.brand} ${vehicle.model}` : ''
}

const { confirm } = useConfirm()

const remove = async (document: Document) => {
  const confirmed = await confirm({
    title: 'Borrar documento',
    message: `¿Borrar «${document.title}»? El fichero no se puede recuperar.`,
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('documents.destroy', document.id), { preserveScroll: true })
}
</script>

<template>
  <Head title="Documentos" />

  <WebLayout>
    <template #header>Documentos{{ single ? ` · ${single.brand} ${single.model}` : '' }}</template>

    <div class="mx-auto max-w-4xl space-y-6">
      <div class="flex flex-wrap gap-2">
        <template v-for="item in vehicles" :key="item.id">
          <Button as-child size="sm" variant="outline">
            <Link :href="route('documents.create', item.id)">
              Subir documento{{ single ? '' : ` a ${item.brand} ${item.model}` }}
            </Link>
          </Button>
          <Button v-if="documentReaderAvailable" as-child size="sm">
            <Link :href="route('documents.read.create', item.id)">
              Leer documento con IA{{ single ? '' : ` de ${item.brand} ${item.model}` }}
            </Link>
          </Button>
        </template>
      </div>

      <PageCard v-if="!groups.length">
        <div class="py-10 text-center">
          <FileText class="mx-auto mb-3 h-10 w-10 text-muted-foreground" />
          <h3 class="font-medium text-foreground">No hay documentos</h3>
          <p class="text-sm text-muted-foreground">
            {{ vehicles.length ? 'Guarda aquí la ITV, el seguro y las facturas. Solo los ves tú.' : 'Primero da de alta un coche.' }}
          </p>
        </div>
      </PageCard>

      <PageCard v-for="[type, group] in groups" :key="type" :title="documentLabels[type] ?? type">
        <ul class="divide-y divide-border">
          <li v-for="document in group" :key="document.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
            <div class="min-w-0">
              <p class="font-medium text-foreground">{{ document.title }}</p>
              <p class="text-muted-foreground">
                <template v-if="!single">{{ vehicleName(document.vehicle_id) }}</template>
                <template v-if="document.document_date"> {{ formatDate(document.document_date) }}</template>
                <template v-if="document.expiry_date"> · vence el {{ formatDate(document.expiry_date) }}</template>
                <template v-if="document.amount"> · {{ euros(document.amount) }}</template>
              </p>
            </div>
            <div class="flex items-center gap-1">
              <Button as-child size="sm" variant="ghost">
                <a :href="route('documents.file', document.id)" target="_blank" rel="noopener">
                  Ver <ExternalLink class="ml-1 h-3 w-3" />
                </a>
              </Button>
              <Button type="button" size="sm" variant="ghost" @click="remove(document)">Borrar</Button>
            </div>
          </li>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
