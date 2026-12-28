<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { Image as ImageIcon, Lock, Star, Trash2 } from 'lucide-vue-next'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'
import PhotoViewer from '@/Components/PhotoViewer.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { useConfirm } from '@/Composables/useConfirm'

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

const viewer = ref<InstanceType<typeof PhotoViewer> | null>(null)
const viewerPhotos = computed(() =>
  props.photos.map((photo, index) => ({
    url: photo.url,
    alt: `Foto del coche ${index + 1} de ${props.photos.length}`,
  })),
)
const openPhoto = (index: number, event: MouseEvent) =>
  viewer.value?.open(index, event.currentTarget as HTMLElement)

// La portada es la primera que puede ver un comprador.
const cover = computed(() => props.photos.find((photo) => !isPrivate(photo))?.id)

const dragging = ref(false)
const form = useForm({ files: [] as File[], category: 'principal' })
const error = computed(() => Object.values(form.errors)[0])

const upload = (files: File[] | FileList | null | undefined) => {
  const list = files ? (Array.isArray(files) ? files : Array.from(files)) : []
  if (!list.length) return
  form.files = list
  form.post(route('vehicles.photos.store', props.vehicleId), {
    preserveScroll: true,
    onFinish: () => {
      form.files = []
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

const { confirm } = useConfirm()

const remove = async (photo: Photo) => {
  const confirmed = await confirm({
    title: 'Borrar foto',
    message: '¿Borrar esta foto? No se puede deshacer.',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('vehicles.photos.destroy', [props.vehicleId, photo.id]), options)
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
        <FileSourcePicker
          multiple
          :disabled="form.processing"
          :choose-label="form.processing ? `Subiendo ${form.progress?.percentage ?? 0} %` : 'Elegir fotos'"
          @select="upload"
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
      <li v-for="(photo, index) in photos" :key="photo.id" class="overflow-hidden rounded-xl border border-border bg-card">
        <button
          type="button"
          aria-haspopup="dialog"
          class="relative block aspect-[4/3] w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset"
          @click="openPhoto(index, $event)"
        >
          <img :src="photo.thumbnail_url" :alt="viewerPhotos[index].alt" loading="lazy" class="h-full w-full object-cover" />
          <span
            v-if="photo.id === cover || isPrivate(photo)"
            class="absolute left-2 top-2 flex items-center gap-1 rounded-md bg-black/75 px-2 py-1 text-xs font-medium text-white"
          >
            <component :is="isPrivate(photo) ? Lock : Star" class="h-3 w-3" />
            {{ isPrivate(photo) ? 'Solo tú' : 'Portada' }}
          </span>
        </button>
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

    <PhotoViewer ref="viewer" :photos="viewerPhotos" label="Fotos del coche" />
  </div>
</template>
