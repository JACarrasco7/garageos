<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { X } from 'lucide-vue-next'
import PhotoViewer from '@/Components/PhotoViewer.vue'
import ReportButton from '@/Components/ReportButton.vue'
import { useConfirm } from '@/Composables/useConfirm'

const props = withDefaults(
  defineProps<{
    photos: { id: number; url: string; mine?: boolean; hidden?: boolean }[]
    editable?: boolean
    reportable?: boolean
    canModerate?: boolean
  }>(),
  { editable: false, reportable: false, canModerate: false },
)

const { confirm } = useConfirm()
const keep = { preserveScroll: true, preserveState: true }

const viewer = ref<InstanceType<typeof PhotoViewer> | null>(null)
const viewerPhotos = computed(() => props.photos.map((photo, index) => ({ url: photo.url, alt: `Foto ${index + 1}` })))
const openPhoto = (index: number, event: MouseEvent) =>
  viewer.value?.open(index, event.currentTarget as HTMLElement)

const canRemove = (photo: { mine?: boolean }) => photo.mine ?? props.editable

const remove = async (id: number) => {
  const confirmed = await confirm({
    title: 'Borrar foto',
    message: '¿Borrar esta foto?',
    confirmLabel: 'Borrar',
    destructive: true,
  })
  if (!confirmed) return
  router.delete(route('community.photos.destroy', id), keep)
}

const setHidden = (id: number, hidden: boolean) =>
  router.put(route('community.visibility', { type: 'photo', id }), { hidden }, keep)
</script>

<template>
  <ul v-if="photos.length" class="flex flex-wrap gap-3">
    <li v-for="(photo, index) in photos" :key="photo.id" class="space-y-1.5">
      <div class="relative w-fit">
        <button
          type="button"
          aria-haspopup="dialog"
          class="block rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
          @click="openPhoto(index, $event)"
        >
          <img
            :src="photo.url"
            :alt="`Foto ${index + 1}`"
            width="160"
            height="128"
            loading="lazy"
            class="h-32 w-40 rounded-lg object-cover"
            :class="{ 'opacity-50': photo.hidden }"
          />
        </button>
        <button
          v-if="canRemove(photo)"
          type="button"
          class="absolute right-1 top-1 rounded-full bg-black/75 p-1 text-white"
          :aria-label="`Borrar foto ${index + 1}`"
          @click="remove(photo.id)"
        >
          <X class="h-3 w-3" />
        </button>
      </div>
      <p v-if="photo.hidden" class="text-xs text-muted-foreground">Oculta</p>
      <div v-if="(reportable && !photo.mine && !photo.hidden) || canModerate" class="flex flex-wrap gap-3 text-xs text-muted-foreground">
        <ReportButton v-if="reportable && !photo.mine && !photo.hidden" type="photo" :id="photo.id" />
        <button v-if="canModerate" type="button" class="underline" @click="setHidden(photo.id, !photo.hidden)">
          {{ photo.hidden ? 'Volver a mostrar' : 'Ocultar' }}
        </button>
      </div>
    </li>
  </ul>

  <PhotoViewer ref="viewer" :photos="viewerPhotos" label="Fotos" />
</template>
