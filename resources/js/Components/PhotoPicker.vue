<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { ImagePlus, X } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'

const MAX = 4

const files = defineModel<File[]>({ required: true })
defineProps<{ error?: string }>()

const input = ref<HTMLInputElement | null>(null)
const previews = ref<string[]>([])

const release = () => previews.value.forEach((url) => URL.revokeObjectURL(url))
watch(files, (list) => {
  release()
  previews.value = list.map((file) => URL.createObjectURL(file))
})
onBeforeUnmount(release)

const add = (event: Event) => {
  const element = event.target as HTMLInputElement
  files.value = [...files.value, ...(element.files ?? [])].slice(0, MAX)
  element.value = ''
}
</script>

<template>
  <div class="space-y-2">
    <ul v-if="previews.length" class="flex flex-wrap gap-2">
      <li v-for="(url, index) in previews" :key="url" class="relative">
        <img :src="url" :alt="`Foto ${index + 1}`" class="h-20 w-20 rounded-lg object-cover" />
        <button
          type="button"
          class="absolute right-1 top-1 rounded-full bg-black/75 p-1 text-white"
          :aria-label="`Quitar foto ${index + 1}`"
          @click="files = files.filter((_, i) => i !== index)"
        >
          <X class="h-3 w-3" />
        </button>
      </li>
    </ul>
    <Button type="button" size="sm" variant="outline" :disabled="files.length >= MAX" @click="input?.click()">
      <ImagePlus class="h-4 w-4" /> Añadir fotos
    </Button>
    <input ref="input" type="file" class="sr-only" tabindex="-1" aria-label="Fotos" multiple accept="image/jpeg,image/png,image/webp" @change="add" />
    <p v-if="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
  </div>
</template>
