<script setup lang="ts">
import { ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from '@/Components/ui/dialog'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

interface Props {
  open: boolean
  onOpenChange: (open: boolean) => void
}

const props = defineProps<Props>()
const emit = defineEmits<{
  (e: 'openChange', open: boolean): void
}>()

const form = useForm({
  brand: '',
  model: '',
  budget_min: null as number | null,
  budget_max: null as number | null,
  link: '' as string,
  min_year: null as number | null,
  min_power_kw: null as number | null,
  color: '' as string,
  description: '' as string,
})

const submit = () => {
  form.post(route('imports.store'), {
    preserveScroll: true,
    onSuccess: () => {
      emit('openChange', false)
      form.reset()
    },
  })
}

watch(() => props.open, (newVal) => {
  if (!newVal) {
    form.reset()
  }
})
</script>

<template>
  <Dialog :open="props.open" @update:open="emit('openChange', $event)">
    <DialogContent class="max-w-2xl max-h-[90vh] overflow-y-auto">
      <DialogHeader>
        <DialogTitle>Solicitar Importación de Vehículo</DialogTitle>
        <DialogDescription>
          Especifica los requisitos del vehículo que deseas importar. Un representante te contactará para coordinar la importación.
        </DialogDescription>
      </DialogHeader>

      <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div class="space-y-2">
            <Label for="brand">Marca *</Label>
            <Input
              id="brand"
              v-model="form.brand"
              required
              placeholder="BMW"
            />
          </div>
          <div class="space-y-2">
            <Label for="model">Modelo *</Label>
            <Input
              id="model"
              v-model="form.model"
              required
              placeholder="Serie 3"
            />
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div class="space-y-2">
            <Label for="budget_min">Presupuesto mínimo (€)</Label>
            <Input
              id="budget_min"
              type="number"
              v-model="form.budget_min"
              placeholder="5000"
            />
          </div>
          <div class="space-y-2">
            <Label for="budget_max">Presupuesto máximo (€)</Label>
            <Input
              id="budget_max"
              type="number"
              v-model="form.budget_max"
              placeholder="15000"
            />
          </div>
        </div>

        <div class="space-y-2">
          <Label for="link">Enlace de interés</Label>
          <Input
            id="link"
            v-model="form.link"
            placeholder="https://ejemplo.com/anuncio"
          />
          <p class="text-xs text-muted-foreground">Enlace a la lista o anuncio del vehículo (opcional)</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div class="space-y-2">
            <Label for="min_year">Año mínimo</Label>
            <Input
              id="min_year"
              type="number"
              v-model="form.min_year"
              :max="new Date().getFullYear() + 1"
              placeholder="2015"
            />
          </div>
          <div class="space-y-2">
            <Label for="min_power_kw">Potencia mínima (kW)</Label>
            <Input
              id="min_power_kw"
              type="number"
              v-model="form.min_power_kw"
              placeholder="100"
            />
          </div>
        </div>

        <div class="space-y-2">
          <Label for="color">Color preferido</Label>
          <Input
            id="color"
            v-model="form.color"
            placeholder="Blanco, Negro, Azul..."
          />
        </div>

        <div class="space-y-2">
          <Label for="description">Descripción adicional</Label>
          <Textarea
            id="description"
            v-model="form.description"
            placeholder="Detalla cualquier requisito adicional, preferencias, extras deseados (GPS, Bluetooth, etc.) o observaciones..."
            rows="4"
          />
        </div>

        <DialogFooter>
          <Button type="button" variant="outline" @click="emit('openChange', false)">
            Cancelar
          </Button>
          <Button type="submit" :disabled="form.processing">
            <span v-if="form.processing">Enviando...</span>
            <span v-else>Enviar solicitud</span>
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
