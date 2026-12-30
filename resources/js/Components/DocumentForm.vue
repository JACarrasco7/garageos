<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

const props = defineProps<{ vehicleId: number }>()

const types = { ficha: 'Ficha técnica', factura: 'Factura', itv: 'ITV', permiso: 'Permiso de circulación', seguro: 'Seguro', impuesto: 'Impuesto', otro: 'Otro' }

const form = useForm({
  type: 'factura',
  title: '',
  file: null as File | null,
  document_date: '',
  expiry_date: '',
  amount: '',
})

const dragging = ref(false)
const expires = computed(() => ['itv', 'seguro'].includes(form.type))

const pick = (files?: FileList | File[] | null) => {
  const list = files ? (Array.isArray(files) ? files : Array.from(files)) : []
  if (list[0]) form.file = list[0]
}
const drop = (event: DragEvent) => {
  dragging.value = false
  pick(event.dataTransfer?.files)
}
const submit = () => form.post(route(`documents.store`, props.vehicleId))
</script>

<template>
  <form class="space-y-5" @submit.prevent="submit">
    <div class="space-y-2">
      <Label for="file">Fichero</Label>
      <div
        class="space-y-3 rounded-lg border-2 border-dashed p-6 text-center text-sm focus-within:ring-2 focus-within:ring-ring"
        :class="dragging ? 'border-primary bg-primary/10' : 'border-border'"
        @dragover.prevent="dragging = true"
        @dragleave="dragging = false"
        @drop.prevent="drop"
      >
        <div>
          <span v-if="form.file" class="block break-all font-medium">{{ form.file.name }}</span>
          <span v-else class="block font-medium">Arrastra un fichero aquí o elige una opción</span>
          <span class="mt-1 block text-muted-foreground">{{ form.file ? 'Puedes cambiarlo cuando quieras' : 'PDF o foto, hasta 10 MB' }}</span>
        </div>
        <FileSourcePicker
          id="file"
          accept="application/pdf,image/jpeg,image/png,image/webp,image/heic,image/heif"
          class="justify-center"
          @select="pick"
        />
      </div>
      <p v-if="form.errors.file" class="text-sm text-destructive">{{ form.errors.file }}</p>
    </div>

    <div class="space-y-2">
      <Label for="type">Qué es</Label>
      <select id="type" v-model="form.type" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
        <option v-for="(label, value) in types" :key="value" :value="value">{{ label }}</option>
      </select>
      <p v-if="form.errors.type" class="text-sm text-destructive">{{ form.errors.type }}</p>
      <p v-if="form.type === 'permiso'" class="rounded-lg border border-border bg-muted/40 p-3 text-sm text-muted-foreground">
        Solo lo guardamos para que lo tengas; no lo leemos ni lo usamos. Se queda en tu espacio privado.
      </p>
    </div>

    <div v-if="expires" class="space-y-2">
      <Label for="expiry_date">Válido hasta</Label>
      <Input id="expiry_date" v-model="form.expiry_date" type="date" />
      <p class="text-sm text-muted-foreground">Con esta fecha se pone el aviso.</p>
      <p v-if="form.errors.expiry_date" class="text-sm text-destructive">{{ form.errors.expiry_date }}</p>
    </div>

    <div class="space-y-2">
      <Label for="title">Nombre (opcional)</Label>
      <Input id="title" v-model="form.title" maxlength="150" placeholder="Póliza 2027" />
      <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div class="space-y-2">
        <Label for="document_date">Fecha</Label>
        <Input id="document_date" v-model="form.document_date" type="date" />
        <p v-if="form.errors.document_date" class="text-sm text-destructive">{{ form.errors.document_date }}</p>
      </div>
      <div class="space-y-2">
        <Label for="amount">Importe (€)</Label>
        <Input id="amount" v-model="form.amount" type="number" inputmode="decimal" step="0.01" min="0" />
        <p v-if="form.errors.amount" class="text-sm text-destructive">{{ form.errors.amount }}</p>
      </div>
    </div>

    <div class="flex flex-wrap justify-end gap-3">
      <Button as-child variant="ghost">
        <Link :href="route(`vehicles.show`, vehicleId)">Cancelar</Link>
      </Button>
      <Button type="submit" :disabled="form.processing || !form.file">{{ form.processing ? 'Subiendo…' : 'Guardar' }}</Button>
    </div>
  </form>
</template>
