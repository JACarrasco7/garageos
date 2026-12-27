<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link2, Send, Share2 } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { copyText, telegramShareUrl } from '@/lib/share'

const props = defineProps<{ url: string; title: string }>()

const canShare = ref(false)
const copied = ref(false)
let resetTimer: ReturnType<typeof setTimeout> | undefined

const telegramUrl = computed(() => telegramShareUrl(props.url, props.title))

onMounted(() => {
  canShare.value = typeof navigator.share === 'function'
})
onBeforeUnmount(() => clearTimeout(resetTimer))

const copy = async () => {
  if (!(await copyText(props.url, 'Copia el enlace:'))) return
  copied.value = true
  clearTimeout(resetTimer)
  resetTimer = setTimeout(() => (copied.value = false), 2000)
}

const share = async () => {
  if (!navigator.share) return
  await navigator.share({ title: props.title, url: props.url }).catch(() => undefined)
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <Button as-child size="sm" variant="outline">
      <a :href="telegramUrl" target="_blank" rel="noopener">
        <Send class="h-4 w-4" /> Telegram
      </a>
    </Button>
    <Button size="sm" variant="outline" @click="copy">
      <Link2 class="h-4 w-4" /> {{ copied ? 'Enlace copiado' : 'Copiar enlace' }}
    </Button>
    <Button v-if="canShare" size="sm" variant="outline" @click="share">
      <Share2 class="h-4 w-4" /> Compartir...
    </Button>
  </div>
</template>
