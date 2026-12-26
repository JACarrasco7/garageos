<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { Image as ImageIcon, Lock, Star, Trash2, Upload } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'

interface Photo {
  id: number
  url: string
  thumbnail_url: string
  category: string
}

const props = defineProps<{
  vehicleId: number
  photos: Photo[]
  categories: { value: string; label: string; private: boolean }[]
}>()

const publicCategories = computed(() => props.categories.filter((category) => !category.private))
const privateCategories = computed(() => props.categories.filter((category) => category.private))
const isPrivate = (photo: Photo) => privateCategories.value.some((category) => category.value === photo.category)

// La portada es la primera que puede ver un comprador.
const cover = computed(() => props.photos.find((photo) => !isPrivate(photo))?.id)

const input = ref<HTMLInputElement | null>(null)
const dragging = ref(false)
const form = useForm({ files: [] as File[], category: 'principal' })
const error = computed(() => Object.values(form.errors)[0])

const upload = (files: FileList | null | undefined) => {
  if (!files?.length) return
  form.files = [...files]
  form.post(route('vehicles.photos.store', props.vehicleId), {
    preserveScroll: true,
    onFinish: () => {
      form.files = []
      if (input.value) input.value.value = ''
    },
  })
}

const options = { preserveScroll: true, preserveState: true }
const setCategory = (photo: Photo, category: string) =>
  router.put(route('vehicles.photos.update', [props.vehicleId, photo.id]), { category }, options)

const makeCover = (photo: Photo) =>
  router.post(
    route('vehicles.photos.reorder', props.vehicleId),
    { photo_ids: [photo.id, ...props.photos.filter((other) => other.id !== photo.id).map((other) => other.id)] },
    options,
  )

const remove = (photo: Photo) => {
  if (window.confirm('¿Borrar esta foto? No se puede deshacer.')) {
    router.delete(route('vehicles.photos.destroy', [props.vehicleId, photo.id]), options)
  }
}
</script>

<template>
  <div class="space-y-6">
    <section
      class="space-y-4 rounded-xl border border-dashed p-5"
      :class="dragging ? 'border-primary bg-primary/10' : 'border-input'"
      @dragover.prevent="dragging = true"
      @dragleave="dragging = false"
      @drop.prevent="((dragging = false), upload($event.dataTransfer?.files))"
    >
      <div class="flex flex-wrap items-end gap-3">
        <div class="min-w-0 flex-1 basis-48 space-y-2">
          <Label for="category">¿De qué son?</Label>
          <select id="category" v-model="form.category" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
            <optgroup label="Las ven los compradores">
              <option v-for="category in publicCategories" :key="category.value" :value="category.value">{{ category.label }}</option>
            </optgroup>
            <optgroup label="Solo las ves tú">
              <option v-for="category in privateCategories" :key="category.value" :value="category.value">{{ category.label }}</option>
            </optgroup>
          </select>
        </div>
        <Button type="button" :disabled="form.processing" @click="input?.click()">
          <Upload class="h-4 w-4" /> {{ form.processing ? `Subiendo ${form.progress?.percentage ?? 0} %` : 'Elegir fotos' }}
        </Button>
        <input
          ref="input"
          type="file"
          class="sr-only"
          tabindex="-1"
          aria-label="Fotos"
          multiple
          accept="image/jpeg,image/png,image/webp"
          @change="upload(($event.target as HTMLInputElement).files)"
        />
      </div>
      <p class="text-sm text-muted-foreground">Hasta 10 cada vez. Les quitamos la ubicación que guarda el móvil.</p>
      <p v-if="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
    </section>

    <div v-if="!photos.length" class="py-10 text-center text-muted-foreground">
      <ImageIcon class="mx-auto mb-3 h-10 w-10" />
      <p>Todavía no hay fotos. Empieza por una de tres cuartos: será la portada.</p>
    </div>

    <ul v-else class="grid grid-cols-2 gap-4 md:grid-cols-3">
      <li v-for="photo in photos" :key="photo.id" class="overflow-hidden rounded-xl border border-border bg-card">
        <a :href="photo.url" target="_blank" rel="noopener" class="relative block aspect-[4/3]">
          <img :src="photo.thumbnail_url" alt="Foto del coche" loading="lazy" class="h-full w-full object-cover" />
          <span
            v-if="photo.id === cover || isPrivate(photo)"
            class="absolute left-2 top-2 flex items-center gap-1 rounded-md bg-black/75 px-2 py-1 text-xs font-medium text-white"
          >
            <component :is="isPrivate(photo) ? Lock : Star" class="h-3 w-3" />
            {{ isPrivate(photo) ? 'Solo tú' : 'Portada' }}
          </span>
        </a>
        <div class="flex items-center gap-1 p-2">
          <select
            :value="photo.category"
            aria-label="De qué es la foto"
            class="h-9 min-w-0 flex-1 rounded-md border border-input bg-background px-2 text-sm"
            @change="setCategory(photo, ($event.target as HTMLSelectElement).value)"
          >
            <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option>
          </select>
          <Button
            v-if="photo.id !== cover && !isPrivate(photo)"
            type="button"
            size="icon"
            variant="ghost"
            aria-label="Poner de portada"
            title="Poner de portada"
            @click="makeCover(photo)"
          >
            <Star class="h-4 w-4" />
          </Button>
          <Button type="button" size="icon" variant="ghost" aria-label="Borrar foto" title="Borrar foto" @click="remove(photo)">
            <Trash2 class="h-4 w-4" />
          </Button>
        </div>
      </li>
    </ul>
  </div>
</template>
