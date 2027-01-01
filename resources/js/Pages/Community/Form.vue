<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PhotoPicker from '@/Components/PhotoPicker.vue'
import BigButton from '@/Components/BigButton.vue'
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

interface SimilarTopic {
  id: number
  title: string
  brand: string | null
  model: string | null
  url: string
}

const similarTopics = ref<SimilarTopic[]>([])
let similarTimer: ReturnType<typeof setTimeout> | undefined
let similarRequest = 0

const searchSimilar = async (title: string) => {
  const request = ++similarRequest
  const query: Record<string, string> = { title }
  if (form.brand.trim()) query.brand = form.brand.trim()
  if (form.model.trim()) query.model = form.model.trim()
  if (props.topic) query.exclude = String(props.topic.id)

  try {
    const response = await fetch(route('community.similar', query), {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
    if (!response.ok) throw new Error(`Error ${response.status}`)
    const data = await response.json()
    if (request !== similarRequest) return
    similarTopics.value = data.topics ?? []
  } catch {
    if (request !== similarRequest) return
    similarTopics.value = []
  }
}

watch(
  [() => form.title, () => form.brand, () => form.model],
  () => {
    clearTimeout(similarTimer)
    const title = form.title.trim()
    if (title.length < 2) {
      similarRequest++
      similarTopics.value = []
      return
    }
    similarTimer = setTimeout(() => searchSimilar(title), 350)
  },
  { immediate: true },
)

onBeforeUnmount(() => clearTimeout(similarTimer))

const useVehicle = (vehicle: { brand: string; model: string }) => Object.assign(form, { brand: vehicle.brand, model: vehicle.model })
const save = () => (props.topic ? form.put(route('community.update', props.topic.id)) : form.post(route('community.store')))
</script>

<template>
  <Head :title="topic ? 'Editar tema' : 'Abrir un tema'" />

  <WebLayout>
    <template #header>Foro</template>

    <div class="mx-auto max-w-2xl">
      <PageCard>
        <form class="space-y-5 pt-5" @submit.prevent="save">
          <div class="space-y-2">
            <Label for="category">De qué va</Label>
            <select id="category" v-model="form.category" class="h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
              <option v-for="(label, value) in categories" :key="value" :value="value">{{ label }}</option>
            </select>
          </div>

          <div class="space-y-2">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="brand">Marca (opcional)</Label>
                <Input id="brand" v-model="form.brand" maxlength="50" class="h-11" />
              </div>
              <div class="space-y-2">
                <Label for="model">Modelo (opcional)</Label>
                <Input id="model" v-model="form.model" maxlength="80" class="h-11" />
              </div>
            </div>
            <div class="flex flex-wrap gap-2">
              <Button v-for="vehicle in vehicles" :key="vehicle.id" type="button" size="sm" variant="outline" class="min-h-11" @click="useVehicle(vehicle)">
                Mi {{ vehicle.brand }} {{ vehicle.model }}
              </Button>
            </div>
          </div>

          <div class="space-y-2">
            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="engine">Motor (opcional)</Label>
                <Input id="engine" v-model="form.engine" maxlength="80" placeholder="1.6 TDI 115 CV" class="h-11" />
                <p v-if="form.errors.engine" class="text-sm text-destructive">{{ form.errors.engine }}</p>
              </div>
              <div class="space-y-2">
                <Label for="km">Kilómetros (opcional)</Label>
                <Input id="km" v-model="form.km" type="number" inputmode="numeric" min="0" class="h-11" />
                <p v-if="form.errors.km" class="text-sm text-destructive">{{ form.errors.km }}</p>
              </div>
            </div>
          </div>

          <div class="space-y-2">
            <Label for="title">Título</Label>
            <Input id="title" v-model="form.title" maxlength="150" placeholder="Tirones en frío a 2.000 vueltas" required class="h-11" />
            <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
            <div v-if="similarTopics.length" class="space-y-1 border-t border-rule-soft pt-2 text-[15px]">
              <p class="font-bold text-foreground">¿Es alguno de estos?</p>
              <ul class="space-y-1">
                <li v-for="item in similarTopics" :key="item.id">
                  <a :href="item.url" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center text-link underline">{{ item.title }}</a>
                  <span v-if="item.brand" class="text-muted-foreground"> · {{ item.brand }} {{ item.model }}</span>
                </li>
              </ul>
            </div>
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

          <div class="sticky bottom-[4.5rem] z-30 -mx-5 flex items-center gap-3 border-t border-border bg-card px-4 py-3 pr-20 shadow-lg md:static md:mx-0 md:justify-end md:border-0 md:bg-transparent md:p-0 md:pr-0 md:shadow-none">
            <BigButton type="submit" :disabled="form.processing">{{ topic ? 'Guardar' : 'Publicar' }}</BigButton>
          </div>
          <p class="text-center">
            <Link
              :href="topic ? route('community.show', topic.id) : route('community.index')"
              class="inline-flex min-h-11 items-center text-[15px] text-link underline"
            >
              Cancelar
            </Link>
          </p>
        </form>
      </PageCard>
    </div>
  </WebLayout>
</template>
