<script setup lang="ts">
import { computed, ref } from 'vue'
import PhotoViewer from '@/Components/PhotoViewer.vue'

const props = defineProps<{ urls: string[]; title: string }>()

const viewer = ref<InstanceType<typeof PhotoViewer> | null>(null)
const viewerPhotos = computed(() => props.urls.map((url, index) => ({ url, alt: `${props.title}, foto ${index + 1}` })))
const openPhoto = (index: number, event: MouseEvent) =>
  viewer.value?.open(index, event.currentTarget as HTMLElement)
</script>

<template>
  <div v-if="urls.length" class="mt-2 flex flex-wrap gap-2">
    <button
      v-for="(url, index) in urls"
      :key="url"
      type="button"
      aria-haspopup="dialog"
      class="block rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
      @click="openPhoto(index, $event)"
    >
      <img :src="url" :alt="`${title}, foto ${index + 1}`" width="80" height="80" loading="lazy" class="h-20 w-20 rounded-md object-cover" />
    </button>
  </div>

  <PhotoViewer ref="viewer" :photos="viewerPhotos" :label="title" />
</template>
