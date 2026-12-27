<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PhotoPicker from '@/Components/PhotoPicker.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps<{
  categories: Record<string, string>
  vehicles: { id: number; brand: string; model: string }[]
  initial?: {
    issue_id?: number | null
    category?: string
    brand: string
    model: string
    engine?: string
    km?: number | null
    title?: string
    body?: string
  }
  topic?: {
    id: number
    category: string
    brand: string | null
    model: string | null
    engine: string | null
    km: number | null
    title: string
    body: string
  }
}>()

const form = useForm({
  category: props.topic?.category ?? props.initial?.category ?? 'averias',
  brand: props.topic?.brand ?? props.initial?.brand ?? '',
  model: props.topic?.model ?? props.initial?.model ?? '',
  engine: props.topic?.engine ?? props.initial?.engine ?? '',
  km: props.topic?.km ?? props.initial?.km ?? '',
  title: props.topic?.title ?? props.initial?.title ?? '',
  body: props.topic?.body ?? props.initial?.body ?? '',
  issue_id: props.topic ? null : (props.initial?.issue_id ?? null),
  photos: [] as File[],
})
const photoError = computed(() => Object.entries(form.errors).find(([field]) => field.startsWith('photos'))?.[1])

const useVehicle = (vehicle: { brand: string; model: string }) => Object.assign(form, { brand: vehicle.brand, model: vehicle.model })
const save = () => (props.topic ? form.put(route('community.update', props.topic.id)) : form.post(route('community.store')))
</script>

<template>
  <Head :title="topic ? 'Editar tema' : 'Abrir un tema'" />

  <WebLayout>
    <template #header>{{ topic ? 'Editar tema' : 'Abrir un tema' }}</template>

    <div class="mx-auto max-w-2xl">
      <PageCard>
        <form class="space-y-5 pt-5" @submit.prevent="save">
          <div class="space-y-2">
            <Label for="category">De qué va</Label>
            <select id="category" v-model="form.category" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
              <option v-for="(label, value) in categories" :key="value" :value="value">{{ label }}</option>
            </select>
          </div>

          <div class="space-y-2">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="brand">Marca (opcional)</Label>
                <Input id="brand" v-model="form.brand" maxlength="50" />
              </div>
              <div class="space-y-2">
                <Label for="model">Modelo (opcional)</Label>
                <Input id="model" v-model="form.model" maxlength="80" />
              </div>
            </div>
            <div class="flex flex-wrap gap-2">
              <Button v-for="vehicle in vehicles" :key="vehicle.id" type="button" size="sm" variant="outline" @click="useVehicle(vehicle)">
                Mi {{ vehicle.brand }} {{ vehicle.model }}
              </Button>
            </div>
          </div>

          <div class="space-y-2">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="engine">Motor (opcional)</Label>
                <Input id="engine" v-model="form.engine" maxlength="80" placeholder="1.6 TDI 115 CV" />
                <p v-if="form.errors.engine" class="text-sm text-destructive">{{ form.errors.engine }}</p>
              </div>
              <div class="space-y-2">
                <Label for="km">Kilómetros (opcional)</Label>
                <Input id="km" v-model="form.km" type="number" inputmode="numeric" min="0" />
                <p v-if="form.errors.km" class="text-sm text-destructive">{{ form.errors.km }}</p>
              </div>
            </div>
          </div>

          <div class="space-y-2">
            <Label for="title">Título</Label>
            <Input id="title" v-model="form.title" maxlength="150" placeholder="Tirones en frío a 2.000 vueltas" required />
            <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
          </div>

          <div class="space-y-2">
            <Label for="body">Cuéntalo</Label>
            <Textarea id="body" v-model="form.body" rows="8" maxlength="10000" required />
            <p class="text-xs text-muted-foreground">
              Año, motor, kilómetros y qué has probado ya. No pongas matrículas ni datos personales: lo lee todo el mundo.
            </p>
            <p v-if="form.errors.body" class="text-sm text-destructive">{{ form.errors.body }}</p>
          </div>

          <PhotoPicker v-if="!topic" v-model="form.photos" :error="photoError" />

          <div class="flex justify-end gap-3">
            <Button as-child variant="ghost">
              <Link :href="topic ? route('community.show', topic.id) : route('community.index')">Cancelar</Link>
            </Button>
            <Button type="submit" :disabled="form.processing">{{ topic ? 'Guardar' : 'Publicar' }}</Button>
          </div>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
