<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/Components/ui/dialog'

const props = defineProps<{ file: File }>()
const emit = defineEmits<{ done: [file: File] }>()

const MAX_SIDE = 2800
const open = ref(false)
const failed = ref(false)
const canvas = ref<HTMLCanvasElement | null>(null)
const boxes = ref<{ x: number; y: number; width: number; height: number }[]>([])
let picture: ImageBitmap | null = null
let start: { x: number; y: number } | null = null

const draw = () => {
  const context = canvas.value?.getContext('2d')
  if (!context || !picture) return
  context.drawImage(picture, 0, 0, canvas.value!.width, canvas.value!.height)
  context.fillStyle = '#000'
  boxes.value.forEach((box) => context.fillRect(box.x, box.y, box.width, box.height))
}

watch(open, async (isOpen) => {
  if (!isOpen) return
  boxes.value = []
  failed.value = false
  try {
    picture = await createImageBitmap(props.file, { imageOrientation: 'from-image' })
  } catch {
    failed.value = true
    return
  }
  await nextTick()
  const scale = Math.min(1, MAX_SIDE / Math.max(picture.width, picture.height))
  canvas.value!.width = Math.round(picture.width * scale)
  canvas.value!.height = Math.round(picture.height * scale)
  draw()
})

const position = (event: PointerEvent) => {
  const area = canvas.value!.getBoundingClientRect()
  return {
    x: ((event.clientX - area.left) / area.width) * canvas.value!.width,
    y: ((event.clientY - area.top) / area.height) * canvas.value!.height,
  }
}
const begin = (event: PointerEvent) => {
  canvas.value!.setPointerCapture(event.pointerId)
  start = position(event)
  boxes.value.push({ ...start, width: 0, height: 0 })
}
const move = (event: PointerEvent) => {
  if (!start) return
  const end = position(event)
  boxes.value[boxes.value.length - 1] = {
    x: Math.min(start.x, end.x),
    y: Math.min(start.y, end.y),
    width: Math.abs(end.x - start.x),
    height: Math.abs(end.y - start.y),
  }
  draw()
}
const end = () => {
  start = null
  const last = boxes.value.at(-1)
  if (last && (last.width < 4 || last.height < 4)) undo()
}
const undo = () => {
  boxes.value.pop()
  draw()
}
const save = () =>
  canvas.value!.toBlob(
    (blob) => {
      if (!blob) return
      emit('done', new File([blob], props.file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }))
      open.value = false
    },
    'image/jpeg',
    0.9,
  )
</script>

<template>
  <Button type="button" variant="outline" size="sm" @click="open = true">Tapar datos personales</Button>

  <Dialog v-model:open="open">
    <DialogContent class="max-h-[95dvh] max-w-3xl overflow-y-auto">
      <DialogHeader>
        <DialogTitle>Tapar datos personales</DialogTitle>
        <DialogDescription>
          Arrastra sobre tu nombre, dirección, DNI o teléfono. Lo tapado no se guarda en ningún sitio.
        </DialogDescription>
      </DialogHeader>
      <p v-if="failed" class="text-sm text-destructive">No se puede abrir esta imagen.</p>
      <template v-else>
        <canvas
          ref="canvas"
          class="mx-auto block max-h-[65dvh] max-w-full cursor-crosshair touch-none rounded-md border border-border"
          @pointerdown.prevent="begin"
          @pointermove="move"
          @pointerup="end"
          @pointercancel="end"
        />
        <div class="flex flex-wrap justify-end gap-2">
          <Button type="button" variant="ghost" :disabled="!boxes.length" @click="undo">Deshacer</Button>
          <Button type="button" :disabled="!boxes.length" @click="save">Usar así</Button>
        </div>
      </template>
    </DialogContent>
  </Dialog>
</template>
