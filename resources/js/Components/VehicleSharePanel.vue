<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Users } from 'lucide-vue-next'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { formatDate } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'

interface Member {
  id: number
  status: 'pending' | 'accepted' | 'expired'
  name: string | null
  expires_at: string
  accepted_at: string | null
  invite_url: string | null
}

const props = defineProps<{
  vehicleId: number
  members: Member[]
}>()

const keep = { preserveScroll: true, preserveState: true }
const copiedId = ref<number | null>(null)
const { confirm, prompt } = useConfirm()

const used = computed(() => props.members.filter((member) => member.status !== 'expired').length)

const createInvite = () => router.post(route('vehicles.members.store', props.vehicleId), {}, keep)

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
        Quien acepte el enlace podrá ver el coche, apuntar kilómetros, mantenimientos y averías, y salirse cuando quiera.
        No verá facturas, documentos, fotos privadas, gastos ni el enlace para compradores.
      </p>
      <span class="text-xs text-muted-foreground">{{ used }} de 5</span>
    </div>

    <Button type="button" size="sm" :disabled="used >= 5" @click="createInvite">
      <Users class="h-4 w-4" /> Compartir con alguien de casa
    </Button>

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
          </div>
          <Button type="button" size="sm" variant="outline" @click="revoke(member)">
            {{ member.status === 'accepted' ? 'Quitar acceso' : 'Revocar' }}
          </Button>
        </div>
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
