<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Users } from 'lucide-vue-next'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import SharePermissionsFields, { type SharePermissions } from '@/Components/SharePermissionsFields.vue'
import { formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

interface Member {
  id: number
  status: 'pending' | 'accepted' | 'expired'
  name: string | null
  expires_at: string
  accepted_at: string | null
  invite_url: string | null
  permissions: SharePermissions
}

const props = defineProps<{
  vehicleId: number
  members: Member[]
}>()

const keep = { preserveScroll: true, preserveState: true }
const copiedId = ref<number | null>(null)
const { confirm, prompt } = useConfirm()

const defaultPermissions = (): SharePermissions => ({
  history: true, photos: false, invoices: false, documents: false, expenses: false, private: false,
  issues: true, alerts: true, km: true, add_maintenance: false, update_km: false, add_issues: false,
})

const showCreate = ref(false)
const inviteEmail = ref('')
const newPermissions = ref<SharePermissions>(defaultPermissions())
const editingId = ref<number | null>(null)
const editPermissions = ref<SharePermissions>(defaultPermissions())

const used = computed(() => props.members.filter((member) => member.status !== 'expired').length)

const labels: Record<keyof SharePermissions, string> = {
  history: 'Historial', photos: 'Fotos', invoices: 'Facturas', documents: 'Documentos',
  expenses: 'Precios y gastos', private: 'Datos privados', issues: 'Averías', alerts: 'Avisos', km: 'Km',
  add_maintenance: 'Apuntar trabajos', update_km: 'Actualizar km', add_issues: 'Apuntar averías',
}

const summary = (permissions: SharePermissions) =>
  (Object.keys(labels) as (keyof SharePermissions)[]).filter((key) => permissions?.[key]).map((key) => labels[key])

const createInvite = () => {
  router.post(route('vehicles.members.store', props.vehicleId), {
    permissions: newPermissions.value,
    email: inviteEmail.value.trim() || null,
  }, {
    ...keep,
    onSuccess: () => {
      newPermissions.value = defaultPermissions()
      inviteEmail.value = ''
      showCreate.value = false
    },
  })
}

const startEdit = (member: Member) => {
  editingId.value = member.id
  editPermissions.value = { ...defaultPermissions(), ...member.permissions }
  showCreate.value = false
}

const saveEdit = (member: Member) => {
  router.put(route('vehicles.members.update', { vehicle: props.vehicleId, member: member.id }), {
    permissions: editPermissions.value,
  }, {
    ...keep,
    onSuccess: () => { editingId.value = null },
  })
}

const revoke = async (member: Member) => {
  const accepted = member.status === 'accepted'
  const question = accepted
    ? `¿Quitar el acceso a ${member.name ?? 'esta persona'}?`
    : '¿Revocar esta invitación? El enlace dejará de funcionar.'

  const confirmed = await confirm({
    title: accepted ? 'Quitar acceso' : 'Revocar invitación',
    message: question,
    confirmLabel: accepted ? 'Quitar acceso' : 'Revocar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('vehicles.members.destroy', { vehicle: props.vehicleId, member: member.id }), keep)
}

const copyInvite = async (member: Member) => {
  if (!member.invite_url) return

  try {
    await navigator.clipboard.writeText(member.invite_url)
    copiedId.value = member.id
    setTimeout(() => (copiedId.value = null), 2000)
  } catch {
    prompt({ title: 'Copia el enlace', text: member.invite_url })
  }
}

const statusLabel = (status: Member['status']) =>
  status === 'accepted' ? 'Con acceso' : status === 'pending' ? 'Invitación abierta' : 'Caducada'
</script>

<template>
  <div class="space-y-4 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="max-w-prose text-muted-foreground">
        Elige qué ve y qué puede apuntar cada persona. Nunca podrá borrar el coche, transferirlo, compartirlo ni cambiar
        permisos, y puedes cambiar sus permisos o quitarle el acceso cuando quieras.
      </p>
      <span class="text-xs text-muted-foreground">{{ used }} de 5</span>
    </div>

    <Button type="button" size="sm" :disabled="used >= 5" @click="showCreate = !showCreate">
      <Users class="h-4 w-4" /> {{ showCreate ? 'Cancelar' : 'Compartir con alguien de casa' }}
    </Button>

    <form v-if="showCreate" class="space-y-4 rounded-xl border border-border p-4" @submit.prevent="createInvite">
      <div class="space-y-2">
        <Label for="invite_email">Correo de la persona (opcional)</Label>
        <Input
          id="invite_email"
          v-model="inviteEmail"
          type="email"
          inputmode="email"
          autocomplete="off"
          placeholder="nombre@ejemplo.com"
        />
        <p class="text-xs text-muted-foreground">
          Si tiene cuenta en GarageOS, le avisamos por correo. También puedes copiar el enlace y mandárselo tú.
        </p>
      </div>
      <SharePermissionsFields v-model="newPermissions" mode="member" />
      <div class="flex justify-end gap-2">
        <Button type="button" variant="ghost" @click="showCreate = false">Cancelar</Button>
        <Button type="submit">Crear invitación</Button>
      </div>
    </form>

    <p v-if="!props.members.length" class="text-muted-foreground">Todavía no has compartido este coche con nadie.</p>
    <ul v-else class="divide-y divide-border rounded-xl border border-border">
      <li v-for="member in props.members" :key="member.id" class="space-y-2 p-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="flex flex-wrap items-center gap-2 font-medium">
              <span v-if="member.name">{{ member.name }}</span>
              <span v-else>Invitación</span>
              <Badge :variant="member.status === 'accepted' ? 'default' : member.status === 'expired' ? 'destructive' : 'secondary'">
                {{ statusLabel(member.status) }}
              </Badge>
            </p>
            <p v-if="member.status === 'accepted' && member.accepted_at" class="text-muted-foreground">
              Desde el {{ formatDate(member.accepted_at) }}
            </p>
            <p v-else-if="member.status === 'pending'" class="text-muted-foreground">
              Caduca el {{ formatDate(member.expires_at) }} · un solo uso
            </p>
            <p v-else class="text-muted-foreground">Caducó el {{ formatDate(member.expires_at) }}</p>
            <div class="mt-2 flex flex-wrap gap-1">
              <Badge v-for="item in summary(member.permissions)" :key="item" variant="secondary">{{ item }}</Badge>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button type="button" size="sm" variant="outline" @click="startEdit(member)">Cambiar permisos</Button>
            <Button type="button" size="sm" variant="outline" @click="revoke(member)">
              {{ member.status === 'accepted' ? 'Quitar acceso' : 'Revocar' }}
            </Button>
          </div>
        </div>

        <form
          v-if="editingId === member.id"
          class="space-y-4 rounded-xl border border-border p-3"
          @submit.prevent="saveEdit(member)"
        >
          <SharePermissionsFields v-model="editPermissions" mode="member" />
          <div class="flex justify-end gap-2">
            <Button type="button" variant="ghost" @click="editingId = null">Cancelar</Button>
            <Button type="submit">Guardar permisos</Button>
          </div>
        </form>

        <template v-if="member.status === 'pending' && member.invite_url">
          <p class="break-all rounded-lg bg-muted p-2">{{ member.invite_url }}</p>
          <Button type="button" size="sm" @click="copyInvite(member)">
            {{ copiedId === member.id ? 'Copiado' : 'Copiar enlace' }}
          </Button>
        </template>
      </li>
    </ul>
  </div>
</template>
