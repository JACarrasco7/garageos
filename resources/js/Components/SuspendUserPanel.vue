<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { useConfirm } from '@/Composables/useConfirm'

interface ModerationUser {
  id: number
  name: string
  email: string
  suspended: boolean
  until: string | null
  reason: string | null
  superadmin: boolean
  can_suspend: boolean
}

const durations = [
  { value: '7', label: '7 días' },
  { value: '30', label: '30 días' },
  { value: 'indefinite', label: 'Indefinido' },
]

const { confirm } = useConfirm()
const term = ref('')
const users = ref<ModerationUser[]>([])
const loading = ref(false)
const loadError = ref<string | null>(null)
const dialogOpen = ref(false)
const selected = ref<ModerationUser | null>(null)
const durationLabel = ref('')
const suspendForm = useForm({ duration: '', reason: '' })

const load = async () => {
  loading.value = true
  loadError.value = null

  try {
    const { data } = await axios.get(route('community.moderation.users'), { params: { q: term.value.trim() } })
    users.value = data.users
  } catch {
    loadError.value = 'No se han podido cargar los usuarios. Inténtalo de nuevo.'
  } finally {
    loading.value = false
  }
}

const openSuspend = (user: ModerationUser, duration: string, label: string) => {
  selected.value = user
  durationLabel.value = label
  suspendForm.duration = duration
  suspendForm.reason = ''
  suspendForm.clearErrors()
  dialogOpen.value = true
}

const submitSuspend = () => {
  if (!selected.value) return

  suspendForm.post(route('community.moderation.suspend', selected.value.id), {
    preserveScroll: true,
    onSuccess: () => {
      dialogOpen.value = false
      load()
    },
  })
}

const lift = async (user: ModerationUser) => {
  const accepted = await confirm({
    title: `Levantar la suspensión de ${user.name}`,
    message: 'La cuenta podrá volver a publicar, comentar, escribir y pedir presupuestos.',
    confirmLabel: 'Levantar suspensión',
  })
  if (!accepted) return

  router.delete(route('community.moderation.lift', user.id), {
    preserveScroll: true,
    onSuccess: () => load(),
  })
}

const formatDateTime = (iso: string) =>
  new Date(iso).toLocaleString('es-ES', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' })

onMounted(load)
</script>

<template>
  <PageCard title="Suspender cuentas">
    <div class="space-y-4 pt-1">
      <p class="text-[15px] text-muted-foreground">
        La persona suspendida puede entrar, ver y exportar sus coches y borrar su cuenta, pero no publicar, comentar, escribir ni pedir presupuestos. No se puede suspender a un superadmin.
      </p>

      <form class="flex flex-col gap-2 sm:flex-row sm:items-end" role="search" @submit.prevent="load">
        <div class="min-w-0 flex-1 space-y-1">
          <Label for="moderation-user-search">Buscar usuario por nombre o correo</Label>
          <Input id="moderation-user-search" v-model="term" type="search" maxlength="100" placeholder="Nombre o correo" class="h-11" />
        </div>
        <Button type="submit" variant="outline" class="min-h-11 shrink-0" :disabled="loading">
          {{ loading ? 'Buscando…' : 'Buscar' }}
        </Button>
      </form>

      <p v-if="loadError" class="text-sm text-destructive" role="alert">{{ loadError }}</p>
      <p v-else-if="!loading && !users.length" class="text-[15px] text-muted-foreground">No hay usuarios que coincidan con la búsqueda.</p>

      <ul v-if="users.length" class="space-y-3">
        <li
          v-for="user in users"
          :key="user.id"
          class="space-y-2 border-t border-rule-soft pt-3 first:border-t-2 first:border-rule first:pt-3"
        >
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="break-words text-[17px] font-bold text-foreground">{{ user.name }}</p>
              <p class="break-all text-[15px] text-muted-foreground">{{ user.email }}</p>
            </div>
            <span
              class="shrink-0 rounded-full px-2 py-0.5 text-xs font-bold"
              :class="user.suspended ? 'bg-destructive/10 text-destructive' : 'bg-muted text-muted-foreground'"
            >
              {{ user.suspended ? 'Suspendida' : 'Activa' }}
            </span>
          </div>

          <p v-if="user.suspended" class="text-[15px] text-destructive">
            {{ user.until ? `Hasta el ${formatDateTime(user.until)}` : 'Sin fecha de fin' }}<template v-if="user.reason"> · {{ user.reason }}</template>
          </p>

          <p v-if="user.superadmin" class="text-[15px] text-muted-foreground">Es superadmin: no se le puede suspender.</p>

          <div v-else-if="user.can_suspend" class="flex flex-wrap gap-2">
            <template v-if="user.suspended">
              <Button variant="outline" class="min-h-11" @click="lift(user)">Levantar suspensión</Button>
            </template>
            <template v-else>
              <Button
                v-for="option in durations"
                :key="option.value"
                variant="destructive"
                class="min-h-11"
                @click="openSuspend(user, option.value, option.label)"
              >
                Suspender {{ option.label.toLowerCase() }}
              </Button>
            </template>
          </div>
        </li>
      </ul>
    </div>

    <Dialog v-model:open="dialogOpen">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Suspender a {{ selected?.name }}</DialogTitle>
          <DialogDescription>
            Duración: {{ durationLabel }}. Escribe el motivo: la persona suspendida lo verá al entrar.
          </DialogDescription>
        </DialogHeader>
        <div class="space-y-2">
          <Label for="suspension-reason">Motivo</Label>
          <Textarea
            id="suspension-reason"
            v-model="suspendForm.reason"
            rows="4"
            maxlength="500"
            placeholder="Explica brevemente por qué se suspende la cuenta"
          />
          <p v-if="suspendForm.errors.reason" class="text-sm text-destructive">{{ suspendForm.errors.reason }}</p>
          <p v-if="suspendForm.errors.duration" class="text-sm text-destructive">{{ suspendForm.errors.duration }}</p>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="dialogOpen = false">Cancelar</Button>
          <Button variant="destructive" :disabled="suspendForm.processing" @click="submitSuspend">Suspender</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </PageCard>
</template>
