<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { X } from 'lucide-vue-next'
import FileSourcePicker from '@/Components/FileSourcePicker.vue'

const files = defineModel<File[]>({ required: true })
const props = withDefaults(defineProps<{ id?: string; error?: string; max?: number }>(), { max: 4 })

const previews = ref<string[]>([])
const notice = ref('')

const release = () => previews.value.forEach((url) => URL.revokeObjectURL(url))
watch(files, (list) => {
  release()
  previews.value = list.map((file) => URL.createObjectURL(file))
  if (list.length < props.max) notice.value = ''
})
onBeforeUnmount(release)

const add = (incoming: File[]) => {
  const next = [...files.value, ...incoming]
  notice.value = next.length > props.max ? `Solo caben ${props.max} fotos. Se han añadido las que cabían.` : ''
  files.value = next.slice(0, props.max)
}

const remove = (index: number) => {
  notice.value = ''
  files.value = files.value.filter((_, i) => i !== index)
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
          @click="remove(index)"
        >
          <X class="h-3 w-3" />
        </button>
      </li>
    </ul>
    <FileSourcePicker
      :id="props.id"
      multiple
      :disabled="files.length >= props.max"
      choose-label="Añadir fotos"
      @select="add"
    />
    <p v-if="notice" role="status" class="text-sm text-destructive">{{ notice }}</p>
    <p v-if="error" role="alert" class="text-sm text-destructive">{{ error }}</p>
  </div>
</template>
