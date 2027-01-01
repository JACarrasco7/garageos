<script setup lang="ts">
import { nextTick, ref } from 'vue'
import axios from 'axios'
import { MessageCircle, X } from 'lucide-vue-next'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const open = ref(false)
const loading = ref(false)
const text = ref('')
const sessionId = ref<string | null>(null)
const list = ref<HTMLElement | null>(null)
const messages = ref<{ mine: boolean; text: string }[]>([
  { mine: false, text: 'Pregúntame sobre mantenimiento, ITV, papeles o cómo usar la app. No veo los datos de tu coche.' },
])

const add = (mine: boolean, content: string) => {
  messages.value.push({ mine, text: content })
  nextTick(() => list.value?.scrollTo({ top: list.value.scrollHeight }))
}

const send = async () => {
  const message = text.value.trim()
  if (!message || loading.value) return

  add(true, message)
  text.value = ''
  loading.value = true

  try {
    const { data } = await axios.post(route('assistant.chat'), { message, session_id: sessionId.value })
    sessionId.value = data.session_id
    add(false, data.reply)
  } catch (error) {
    const busy = axios.isAxiosError(error) && error.response?.status === 429
    add(false, busy ? 'Demasiadas preguntas seguidas. Espera un minuto.' : 'El asistente no responde ahora mismo. Prueba en un rato.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="fixed bottom-[5.5rem] right-4 z-30 md:bottom-4">
    <section
      v-if="open"
      class="flex h-[min(32rem,calc(100dvh-8rem))] w-[min(24rem,calc(100vw-2rem))] flex-col rounded-2xl border border-border bg-card shadow-xl md:h-[min(32rem,calc(100dvh-2rem))]"
      aria-label="Asistente"
      @keydown.esc="open = false"
    >
      <header class="flex items-center justify-between border-b border-border px-4 py-2">
        <h2 class="font-semibold">Asistente</h2>
        <Button variant="ghost" size="icon" aria-label="Cerrar el asistente" @click="open = false"><X class="h-4 w-4" /></Button>
      </header>

      <div ref="list" class="flex-1 space-y-3 overflow-y-auto p-4 text-sm" aria-live="polite">
        <div v-for="(message, index) in messages" :key="index" class="flex" :class="{ 'justify-end': message.mine }">
          <p
            class="max-w-[85%] whitespace-pre-line break-words rounded-2xl px-3 py-2"
            :class="message.mine ? 'bg-primary text-primary-foreground' : 'bg-muted text-foreground'"
          >{{ message.text }}</p>
        </div>
        <p v-if="loading" class="text-muted-foreground">Pensando…</p>
      </div>

      <form class="space-y-2 border-t border-border p-3" @submit.prevent="send">
        <Label for="assistant-message" class="sr-only">Tu pregunta</Label>
        <Textarea
          id="assistant-message"
          v-model="text"
          rows="2"
          maxlength="2000"
          placeholder="¿Cada cuánto se cambia el líquido de frenos?"
          @keydown.enter.exact.prevent="send"
        />
        <div class="flex items-center justify-between gap-3">
          <p class="text-xs text-muted-foreground">Es una IA y se puede equivocar.</p>
          <Button type="submit" size="sm" :disabled="loading || !text.trim()">Enviar</Button>
        </div>
      </form>
    </section>

    <Button v-else size="icon" class="h-12 w-12 rounded-full shadow-lg" aria-label="Abrir el asistente" @click="open = true">
      <MessageCircle class="h-5 w-5" />
    </Button>
  </div>
</template>
