<script setup lang="ts">
import { ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { Plus } from 'lucide-vue-next'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { formatDate, formatKm, today } from '@/lib/format'
import { useConfirm } from '@/Composables/useConfirm'
import { useKmConfirmation } from '@/Composables/useKmConfirmation'

interface Issue {
  id: number
  title: string
  description: string | null
  reported_date: string
  km: number
  is_open: boolean
  closed_at: string | null
  photo_url: string | null
  created_by_name?: string | null
  entry: { id: number; title: string; service_date: string } | null
}

const props = defineProps<{
  vehicleId: number
  currentKm: number
  issues: Issue[]
}>()

const keep = { preserveScroll: true, preserveState: true }
const { confirmKmJump } = useKmConfirmation()

const showForm = ref(false)
const form = useForm({
  title: '',
  description: '',
  reported_date: today(),
  km: props.currentKm as string | number,
  photo: null as File | null,
  confirmar_km: false,
})

const openForm = () => {
  form.clearErrors()
  showForm.value = true
}

const onPhotoChange = (files: File[]) => {
  form.photo = files[0] ?? null
}

const submit = () => send(false)

const send = (confirmed: boolean) => {
  if (!confirmed) form.confirmar_km = false
  form.post(route('issues.store', props.vehicleId), {
    ...keep,
    onSuccess: () => {
      form.reset()
      showForm.value = false
    },
    onError: async (errors) => {
      if (!confirmed && (await confirmKmJump(errors.km, () => form.clearErrors('km')))) {
        form.confirmar_km = true
        send(true)
      }
    },
  })
}

const closeIssue = (issue: Issue) => router.put(route('issues.close', issue.id), {}, keep)
const reopenIssue = (issue: Issue) => router.put(route('issues.reopen', issue.id), {}, keep)
const { confirm } = useConfirm()

const removeIssue = async (issue: Issue) => {
  const confirmed = await confirm({
    title: 'Borrar avería',
    message: `¿Borrar la avería «${issue.title}»?`,
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('issues.destroy', issue.id), keep)
}
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="max-w-prose text-sm text-muted-foreground">
        Ruidos y fallos que tiene el coche. No salen en el enlace para compradores ni en el informe en PDF.
      </p>
      <Button type="button" size="sm" @click="showForm ? (showForm = false) : openForm()">
        <Plus v-if="!showForm" class="h-4 w-4" /> {{ showForm ? 'Cancelar' : 'Apuntar una avería' }}
      </Button>
    </div>

    <form v-if="showForm" class="space-y-4 rounded-xl border border-border p-4" @submit.prevent="submit">
      <div class="space-y-2">
        <Label for="issue-title">Qué le pasa</Label>
        <Input id="issue-title" v-model="form.title" placeholder="Ruido al frenar, pérdida de aceite…" maxlength="150" required />
        <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
      </div>

      <div class="space-y-2">
        <Label for="issue-description">Detalles (opcional)</Label>
        <Textarea id="issue-description" v-model="form.description" rows="3" placeholder="Cuándo pasa, de dónde viene…" />
        <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div class="space-y-2">
          <Label for="issue-date">Fecha</Label>
          <Input id="issue-date" v-model="form.reported_date" type="date" :max="today()" required />
          <p v-if="form.errors.reported_date" class="text-sm text-destructive">{{ form.errors.reported_date }}</p>
        </div>
        <div class="space-y-2">
          <Label for="issue-km">Kilómetros</Label>
          <Input id="issue-km" v-model="form.km" type="number" inputmode="numeric" min="0" required />
          <p v-if="form.errors.km" class="text-sm text-destructive">{{ form.errors.km }}</p>
        </div>
      </div>

      <div class="space-y-2">
        <Label for="issue-photo">Foto (opcional)</Label>
        <FileSourcePicker id="issue-photo" @select="onPhotoChange" />
        <p v-if="form.photo" class="break-all text-sm text-muted-foreground">{{ form.photo.name }}</p>
        <p v-if="form.errors.photo" class="text-sm text-destructive">{{ form.errors.photo }}</p>
      </div>

      <div class="flex justify-end gap-2">
        <Button type="button" variant="ghost" @click="showForm = false">Cancelar</Button>
        <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Apuntar' }}</Button>
      </div>
    </form>

    <p v-if="!props.issues.length" class="text-sm text-muted-foreground">No hay averías apuntadas.</p>
    <ul v-else class="divide-y divide-border">
      <li v-for="issue in props.issues" :key="issue.id" class="py-4 first:pt-0 last:pb-0">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="flex min-w-0 flex-1 gap-3">
            <a v-if="issue.photo_url" :href="issue.photo_url" target="_blank" rel="noopener" class="shrink-0">
              <img :src="issue.photo_url" :alt="`Foto de ${issue.title}`" class="h-16 w-16 rounded-md object-cover" />
            </a>
            <div class="min-w-0">
              <p class="flex flex-wrap items-center gap-2 font-medium">
                {{ issue.title }}
                <Badge :variant="issue.is_open ? 'destructive' : 'secondary'">{{ issue.is_open ? 'Abierta' : 'Cerrada' }}</Badge>
              </p>
              <p class="text-sm text-muted-foreground">
                {{ formatDate(issue.reported_date) }} · {{ formatKm(issue.km) }}
                <template v-if="issue.created_by_name"> · Apuntado por {{ issue.created_by_name }}</template>
              </p>
              <p v-if="issue.description" class="mt-1 text-sm text-muted-foreground">{{ issue.description }}</p>
              <p v-if="issue.entry" class="mt-1 text-sm text-muted-foreground">
                Arreglada con «{{ issue.entry.title }}» ({{ formatDate(issue.entry.service_date) }})
              </p>
              <p v-else-if="!issue.is_open && issue.closed_at" class="mt-1 text-sm text-muted-foreground">
                Cerrada el {{ formatDate(issue.closed_at) }}
              </p>
            </div>
          </div>
          <div class="flex shrink-0 flex-wrap justify-end gap-2">
            <Button v-if="issue.is_open" as-child size="sm" variant="outline">
              <Link :href="route('community.create', { issue: issue.id })">Preguntar en el foro</Link>
            </Button>
            <Button v-if="issue.is_open" type="button" size="sm" @click="closeIssue(issue)">Cerrar</Button>
            <Button v-else type="button" size="sm" variant="outline" @click="reopenIssue(issue)">Reabrir</Button>
            <Button type="button" size="sm" variant="ghost" @click="removeIssue(issue)">Borrar</Button>
          </div>
        </div>
      </li>
    </ul>
  </div>
</template>
