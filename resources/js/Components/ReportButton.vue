<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps<{ type: 'topic' | 'reply' | 'comment' | 'photo' | 'route' | 'meetup' | 'car' | 'review'; id: number }>()

const open = ref(false)
const reasonId = `report-reason-${props.type}-${props.id}`

const form = useForm({ reason: '' })

const openDialog = () => {
  form.clearErrors()
  form.reset()
  open.value = true
}

const closeDialog = () => {
  open.value = false
  form.clearErrors()
  form.reset()
}

const submit = () => {
  form
    .transform((data) => ({ ...data, type: props.type, id: props.id }))
    .post(route('community.reports.store'), {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => closeDialog(),
    })
}
</script>

<template>
  <button type="button" class="inline-flex min-h-10 items-center underline" @click="openDialog">Denunciar</button>

  <Dialog v-model:open="open">
    <DialogContent>
      <DialogHeader>
        <DialogTitle>Denunciar contenido</DialogTitle>
        <DialogDescription>Cuéntanos qué pasa con este contenido y lo revisaremos.</DialogDescription>
      </DialogHeader>

      <div class="space-y-2">
        <Label :for="reasonId">Motivo</Label>
        <Textarea
          :id="reasonId"
          v-model="form.reason"
          rows="4"
          maxlength="500"
          placeholder="Explica brevemente el motivo de la denuncia"
        />
        <p v-if="form.errors.reason" class="text-sm text-destructive">{{ form.errors.reason }}</p>
      </div>

      <DialogFooter>
        <Button variant="outline" @click="closeDialog">Cancelar</Button>
        <Button :disabled="form.processing" @click="submit">Enviar</Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
