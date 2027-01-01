<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { ExternalLink, FileText } from 'lucide-vue-next'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import EmptyState from '@/Components/EmptyState.vue'
import HistoryRow from '@/Components/HistoryRow.vue'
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
      <div v-if="single" class="space-y-2">
        <BigButton :href="route('documents.create', single.id)">Subir documento</BigButton>
        <BigButton v-if="documentReaderAvailable" variant="secondary" :href="route('documents.read.create', single.id)">Leer documento con IA</BigButton>
      </div>
      <div v-else-if="vehicles.length" class="flex flex-wrap gap-2">
        <template v-for="item in vehicles" :key="item.id">
          <Button as-child class="min-h-11 whitespace-normal">
            <Link :href="route('documents.create', item.id)">
              Subir documento a {{ item.brand }} {{ item.model }}
            </Link>
          </Button>
          <Button v-if="documentReaderAvailable" as-child variant="outline" class="min-h-11 whitespace-normal">
            <Link :href="route('documents.read.create', item.id)">
              Leer documento con IA de {{ item.brand }} {{ item.model }}
            </Link>
          </Button>
        </template>
      </div>

      <div v-if="!groups.length" class="rounded-[10px] border border-border bg-card">
        <EmptyState
          :icon="FileText"
          title="No hay documentos"
          :description="vehicles.length ? 'Guarda aquí la ITV, el seguro y las facturas. Solo los ves tú.' : 'Primero da de alta un coche.'"
        />
      </div>

      <PageCard v-for="[type, group] in groups" :key="type" :title="documentLabels[type] ?? type">
        <ul>
          <HistoryRow
            v-for="document in group"
            :key="document.id"
            :title="document.title"
            :date="document.document_date"
            :amount="document.amount ? euros(document.amount) : null"
            :note="[!single ? vehicleName(document.vehicle_id) : '', document.expiry_date ? `Vence el ${formatDate(document.expiry_date)}` : ''].filter(Boolean).join(' · ') || null"
          >
            <template #actions>
              <Button as-child size="sm" variant="ghost" class="min-h-11">
                <a :href="route('documents.file', document.id)" target="_blank" rel="noopener">
                  Ver <ExternalLink class="ml-1 h-3 w-3" />
                </a>
              </Button>
              <Button type="button" size="sm" variant="ghost" class="min-h-11" @click="remove(document)">Borrar</Button>
            </template>
          </HistoryRow>
        </ul>
      </PageCard>
    </div>
  </WebLayout>
</template>
