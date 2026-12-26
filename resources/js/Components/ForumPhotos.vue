<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { X } from 'lucide-vue-next'

defineProps<{ photos: { id: number; url: string }[]; editable: boolean }>()

const remove = (id: number) => {
  if (window.confirm('¿Borrar esta foto?')) router.delete(route('community.photos.destroy', id), { preserveScroll: true, preserveState: true })
}
</script>

<template>
  <ul v-if="photos.length" class="flex flex-wrap gap-2">
    <li v-for="(photo, index) in photos" :key="photo.id" class="relative">
      <a :href="photo.url" target="_blank" rel="noopener">
        <img :src="photo.url" :alt="`Foto ${index + 1}`" loading="lazy" class="h-32 w-40 rounded-lg object-cover" />
      </a>
      <button v-if="editable" type="button" class="absolute right-1 top-1 rounded-full bg-black/75 p-1 text-white" :aria-label="`Borrar foto ${index + 1}`" @click="remove(photo.id)">
        <X class="h-3 w-3" />
      </button>
    </li>
  </ul>
</template>
