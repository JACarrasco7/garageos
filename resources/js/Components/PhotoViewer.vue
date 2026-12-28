<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { ChevronLeft, ChevronRight, X } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog'
import { stepPhoto, swipeDirection, type ViewerPhoto } from '@/lib/gallery'

const props = withDefaults(
  defineProps<{
    photos: ViewerPhoto[]
    label?: string
  }>(),
  { label: 'Fotos' },
)

const emit = defineEmits<{ change: [index: number] }>()

const visible = ref(false)
const index = ref(0)
const panel = ref<HTMLElement | null>(null)
let origin: HTMLElement | null = null
let swipeStart: { x: number; y: number } | null = null
let swiped = false
let swipeTimer: number | undefined
let focusObserver: MutationObserver | null = null
let focusTimer: number | undefined

const photo = computed(() => props.photos[index.value])
const multiple = computed(() => props.photos.length > 1)

const clearFocusWait = () => {
  focusObserver?.disconnect()
  focusObserver = null
  window.clearTimeout(focusTimer)
}

const restoreFocus = (target: HTMLElement) => {
  clearFocusWait()
  if (!visible.value) target.focus()
}

const show = (position = 0, from: HTMLElement | null = null) => {
  if (!props.photos.length) return
  clearFocusWait()
  origin = from ?? (document.activeElement instanceof HTMLElement ? document.activeElement : null)
  index.value = Math.min(Math.max(position, 0), props.photos.length - 1)
  swiped = false
  swipeStart = null
  visible.value = true
}

const close = () => {
  visible.value = false
}

const onOpenChange = (value: boolean) => {
  visible.value = value
}

const go = (delta: number) => {
  if (!multiple.value) return
  const next = stepPhoto(index.value, delta, props.photos.length)
  if (next === index.value) return
  index.value = next
  emit('change', next)
}

const onKeydown = (event: KeyboardEvent) => {
  if (event.key === 'ArrowLeft') {
    event.preventDefault()
    go(-1)
  } else if (event.key === 'ArrowRight') {
    event.preventDefault()
    go(1)
  }
}

const onStageClick = () => {
  if (swiped) {
    swiped = false
    return
  }
  close()
}

const onTouchStart = (event: TouchEvent) => {
  const touch = event.touches[0]
  if (!touch) return
  swipeStart = { x: touch.clientX, y: touch.clientY }
  swiped = false
}

const onTouchEnd = (event: TouchEvent) => {
  const start = swipeStart
  swipeStart = null
  const touch = event.changedTouches[0]
  if (!start || !touch) return
  const direction = swipeDirection(touch.clientX - start.x, touch.clientY - start.y)
  if (!direction) return
  swiped = true
  window.clearTimeout(swipeTimer)
  swipeTimer = window.setTimeout(() => {
    swiped = false
  }, 400)
  go(direction)
}

const onTouchCancel = () => {
  swipeStart = null
}

const restoreWhenClosed = async () => {
  const target = origin
  origin = null
  await nextTick()
  if (!target || visible.value) return
  const element = panel.value
  if (!element || !element.isConnected) {
    restoreFocus(target)
    return
  }
  focusObserver = new MutationObserver(() => {
    if (element.isConnected) return
    restoreFocus(target)
  })
  focusObserver.observe(document.body, { childList: true, subtree: true })
  focusTimer = window.setTimeout(() => restoreFocus(target), 500)
}

watch(visible, (isOpen) => {
  if (isOpen) {
    window.addEventListener('keydown', onKeydown)
    return
  }
  window.removeEventListener('keydown', onKeydown)
  window.clearTimeout(swipeTimer)
  void restoreWhenClosed()
})

onBeforeUnmount(() => {
  clearFocusWait()
  window.removeEventListener('keydown', onKeydown)
  window.clearTimeout(swipeTimer)
})

defineExpose({ open: show })
</script>

<template>
  <Dialog :open="visible" @update:open="onOpenChange">
    <DialogContent
      class="left-0 top-0 flex h-dvh max-h-dvh w-full max-w-none translate-x-0 translate-y-0 flex-col gap-0 overflow-hidden border-0 bg-black/95 p-0 text-white shadow-none sm:rounded-none [&>button]:hidden"
    >
      <div ref="panel" class="flex min-h-0 w-full flex-1 flex-col">
        <header class="flex shrink-0 items-center justify-end px-2 py-2">
          <DialogTitle class="sr-only">{{ label }}</DialogTitle>
          <DialogDescription class="sr-only">
            {{ multiple ? 'Usa las flechas izquierda y derecha o desliza para cambiar de foto.' : 'Pulsa cerrar, Escape o fuera de la foto para volver.' }}
          </DialogDescription>
          <Button
            type="button"
            variant="secondary"
            size="icon-lg"
            aria-label="Cerrar"
            class="bg-white/15 text-white hover:bg-white/25 focus-visible:ring-white"
            @click="close"
          >
            <X />
          </Button>
        </header>

        <div
          class="flex min-h-0 flex-1 touch-none select-none items-center justify-center overflow-hidden px-2"
          @click.self="onStageClick"
          @touchstart.passive="onTouchStart"
          @touchend.passive="onTouchEnd"
          @touchcancel.passive="onTouchCancel"
        >
          <img
            v-if="photo"
            :src="photo.url"
            :alt="photo.alt"
            draggable="false"
            class="max-h-full max-w-full object-contain"
          />
        </div>

        <footer v-if="multiple" class="flex shrink-0 items-center justify-center gap-4 px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-1">
          <Button
            type="button"
            variant="secondary"
            size="icon-lg"
            aria-label="Foto anterior"
            class="bg-white/15 text-white hover:bg-white/25 focus-visible:ring-white"
            @click="go(-1)"
          >
            <ChevronLeft />
          </Button>
          <span class="min-w-16 text-center text-sm tabular-nums text-white" aria-live="polite">{{ index + 1 }} de {{ photos.length }}</span>
          <Button
            type="button"
            variant="secondary"
            size="icon-lg"
            aria-label="Foto siguiente"
            class="bg-white/15 text-white hover:bg-white/25 focus-visible:ring-white"
            @click="go(1)"
          >
            <ChevronRight />
          </Button>
        </footer>
      </div>
    </DialogContent>
  </Dialog>
</template>
