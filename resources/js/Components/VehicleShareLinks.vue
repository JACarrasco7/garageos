<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Link2, Plus } from 'lucide-vue-next'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import SharePermissionsFields, { type SharePermissions } from '@/Components/SharePermissionsFields.vue'
import { useConfirm } from '@/Composables/useConfirm'
import { formatDate } from '@/lib/format'

interface ShareLink {
  id: number
  name: string
  url: string
  permissions: SharePermissions
  created_at: string | null
  expires_at: string | null
  visits: number
  last_visited_at: string | null
}

const props = defineProps<{
  vehicleId: number
  links: ShareLink[]
}>()

const keep = { preserveScroll: true, preserveState: true }
const { confirm, prompt } = useConfirm()
const showForm = ref(false)
const name = ref('')
const expiresAt = ref('')
const permissions = ref<SharePermissions>({
  history: true, photos: true, invoices: false, documents: false, expenses: false, private: false,
  issues: false, alerts: false, km: true,
})
const copiedId = ref<number | null>(null)
const errors = ref<Record<string, string>>({})

const activeCount = computed(() => props.links.length)
const labels: Record<keyof SharePermissions, string> = {
  history: 'Historial', photos: 'Fotos', invoices: 'Facturas', documents: 'Documentos',
  expenses: 'Precios y gastos', private: 'Datos privados', issues: 'Averías', alerts: 'Avisos', km: 'Km',
  add_maintenance: 'Apuntar trabajos', update_km: 'Actualizar km', add_issues: 'Apuntar averías',
}

const summary = (item: SharePermissions) =>
  (Object.keys(labels) as (keyof SharePermissions)[]).filter((key) => item[key]).map((key) => labels[key])

const toggleForm = () => {
  showForm.value = !showForm.value
  if (showForm.value) errors.value = {}
}

const create = () => {
  errors.value = {}
  router.post(route('vehicles.share-links.store', props.vehicleId), {
    name: name.value,
    expires_at: expiresAt.value || null,
    permissions: permissions.value,
  }, {
    ...keep,
    onSuccess: () => {
      name.value = ''
      expiresAt.value = ''
      errors.value = {}
      showForm.value = false
    },
    onError: (validationErrors) => {
      errors.value = validationErrors
    },
  })
}

const revoke = async (link: ShareLink) => {
  const confirmed = await confirm({
    title: 'Revocar enlace',
    message: `El enlace «${link.name}» dejará de funcionar al momento. ¿Revocarlo?`,
    confirmLabel: 'Revocar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('vehicles.share-links.destroy', { vehicle: props.vehicleId, link: link.id }), keep)
}

const copy = async (link: ShareLink) => {
  try {
    await navigator.clipboard.writeText(link.url)
    copiedId.value = link.id
    setTimeout(() => (copiedId.value = null), 2000)
  } catch {
    prompt({ title: 'Copia el enlace', text: link.url })
  }
}
</script>

<template>
  <div class="space-y-4 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="max-w-prose text-muted-foreground">
        Puedes crear hasta 5 enlaces públicos distintos, cada uno con su nombre, sus permisos y caducidad opcional.
        Son independientes del enlace principal de arriba.
      </p>
      <span class="text-xs text-muted-foreground">{{ activeCount }} de 5</span>
    </div>

    <Button type="button" size="sm" :disabled="activeCount >= 5" @click="toggleForm">
      <Plus v-if="!showForm" class="h-4 w-4" /> {{ showForm ? 'Cancelar' : 'Crear enlace público' }}
    </Button>

    <form v-if="showForm" class="space-y-4 rounded-xl border border-border p-4" @submit.prevent="create">
      <div class="space-y-2">
        <Label for="share-link-name">Nombre del enlace</Label>
        <Input
          id="share-link-name"
          v-model="name"
          maxlength="80"
          placeholder="Para Juan, el del concesionario…"
          required
          :class="{ 'border-destructive': errors.name }"
          :aria-invalid="!!errors.name"
        />
        <p v-if="errors.name" class="text-sm text-destructive">{{ errors.name }}</p>
      </div>
      <SharePermissionsFields v-model="permissions" mode="link" />
      <div class="max-w-xs space-y-2">
        <Label for="share-link-expires">Caduca el (opcional)</Label>
        <Input
          id="share-link-expires"
          v-model="expiresAt"
          type="date"
          :class="{ 'border-destructive': errors.expires_at }"
          :aria-invalid="!!errors.expires_at"
        />
        <p v-if="errors.expires_at" class="text-sm text-destructive">{{ errors.expires_at }}</p>
      </div>
      <div class="flex justify-end gap-2">
        <Button type="button" variant="ghost" @click="showForm = false">Cancelar</Button>
        <Button type="submit" :disabled="!name.trim()">Crear enlace</Button>
      </div>
    </form>

    <p v-if="!props.links.length" class="text-muted-foreground">Todavía no has creado enlaces públicos.</p>
    <ul v-else class="divide-y divide-border rounded-xl border border-border">
      <li v-for="link in props.links" :key="link.id" class="space-y-2 p-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="flex items-center gap-2 font-medium"><Link2 class="h-4 w-4" /> {{ link.name }}</p>
            <p class="break-all rounded-lg bg-muted p-2 text-xs">{{ link.url }}</p>
            <div class="mt-2 flex flex-wrap gap-1">
              <Badge v-for="item in summary(link.permissions)" :key="item" variant="secondary">{{ item }}</Badge>
            </div>
            <p class="mt-2 text-xs text-muted-foreground">
              <span v-if="link.expires_at">Caduca el {{ formatDate(link.expires_at) }} · </span>
              {{ link.visits === 0 ? 'Sin visitas' : `${link.visits} ${link.visits === 1 ? 'visita' : 'visitas'}` }}
              <span v-if="link.last_visited_at"> · última: {{ formatDate(link.last_visited_at) }}</span>
            </p>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button type="button" size="sm" variant="outline" @click="copy(link)">
              {{ copiedId === link.id ? 'Copiado' : 'Copiar' }}
            </Button>
            <Button type="button" size="sm" variant="outline" @click="revoke(link)">Revocar</Button>
          </div>
        </div>
      </li>
    </ul>
  </div>
</template>
