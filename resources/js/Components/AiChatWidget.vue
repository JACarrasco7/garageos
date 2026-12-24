<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { MessageCircle, X, Send, Loader2 } from 'lucide-vue-next'

interface ChatMessage {
  id?: number
  role: 'user' | 'assistant'
  content: string
}

const isOpen = ref(false)
const messages = ref<ChatMessage[]>([])
const input = ref('')
const loading = ref(false)
const sessionId = ref<string | null>(null)

const toggle = () => {
  isOpen.value = !isOpen.value
  if (isOpen.value && messages.value.length === 0) {
    messages.value.push({
      role: 'assistant',
      content: '¡Hola! Soy el asistente de GarageOS. Pregúntame sobre importaciones, impuestos (IEDMT, ITP), ITV, o cualquier duda del sistema.',
    })
  }
}

const send = () => {
  if (!input.value.trim() || loading.value) return

  const userMsg = input.value.trim()
  messages.value.push({ role: 'user', content: userMsg })
  input.value = ''
  loading.value = true

  router.post('/api/chat', {
    message: userMsg,
    session_id: sessionId.value,
  }, {
    preserveScroll: true,
    onSuccess: (resp: any) => {
      sessionId.value = resp.props?.session_id ?? sessionId.value
      const reply = resp.props?.reply ?? ''
      if (reply) {
        messages.value.push({ role: 'assistant', content: reply })
      }
    },
    onError: () => {
      messages.value.push({ role: 'assistant', content: 'Error de conexión. Inténtalo más tarde.' })
    },
    onFinish: () => loading.value = false,
  })
}

const handleKey = (e: KeyboardEvent) => {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault()
    send()
  }
}
</script>

<template>
  <div class="fixed bottom-4 right-4 z-50">
    <transition
      enter-from-class="scale-95 opacity-0"
      enter-active-class="transition duration-150"
      enter-to-class="scale-100 opacity-100"
      leave-from-class="scale-100 opacity-100"
      leave-active-class="transition duration-150"
      leave-to-class="scale-95 opacity-0"
    >
      <Card v-if="isOpen" class="w-96 h-[500px] flex flex-col shadow-xl">
        <CardHeader class="flex flex-row items-center justify-between py-3">
          <CardTitle class="text-sm">Asistente GarageOS</CardTitle>
          <Button variant="ghost" size="sm" @click="toggle">
            <X class="w-4 h-4" />
          </Button>
        </CardHeader>
        <CardContent class="flex-1 overflow-y-auto space-y-3 text-sm">
          <div
            v-for="(msg, i) in messages"
            :key="i"
            :class="msg.role === 'user' ? 'text-right' : 'text-left'"
          >
            <div
              :class="msg.role === 'user' ? 'inline-block bg-primary text-primary-foreground px-3 py-2 rounded-lg max-w-[80%]' : 'text-foreground'"
            >
              {{ msg.content }}
            </div>
          </div>
          <div v-if="loading" class="flex items-center gap-2 text-muted-foreground">
            <Loader2 class="w-4 h-4 animate-spin" />
            Pensando...
          </div>
        </CardContent>
        <div class="p-3 border-t">
          <form @submit.prevent="send" class="flex gap-2">
            <Input
              v-model="input"
              placeholder="Escribe tu pregunta..."
              @keydown="handleKey"
              :disabled="loading"
              class="flex-1"
            />
            <Button type="submit" size="sm" :disabled="loading || !input.trim()">
              <Send class="w-4 h-4" />
            </Button>
          </form>
        </div>
      </Card>
    </transition>

    <Button
      v-if="!isOpen"
      @click="toggle"
      size="lg"
      class="rounded-full shadow-lg"
      aria-label="Abrir chat IA"
    >
      <MessageCircle class="w-5 h-5" />
    </Button>
  </div>
</template>