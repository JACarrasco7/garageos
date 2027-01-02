<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import BigButton from '@/Components/BigButton.vue'
import { Button } from '@/Components/ui/button'
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { useConfirm } from '@/Composables/useConfirm'

const props = defineProps<{
  conversation: {
    id: number
    title: string | null
    listing_id: number | null
    with: string
    other_id: number
    blocked: boolean
    suspended: boolean
  }
  messages: { id: number; content: string; mine: boolean; sent_at: string }[]
}>()

const end = ref<HTMLElement | null>(null)
const form = useForm({ message: '' })
const reportForm = useForm({ reason: '' })
const reportOpen = ref(false)
const blocking = ref(false)
const { confirm } = useConfirm()

const openReport = () => {
  reportForm.reset()
  reportForm.clearErrors()
  reportOpen.value = true
}

const submitReport = () =>
  reportForm.post(route('messaging.report', props.conversation.id), {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      reportOpen.value = false
      reportForm.reset()
    },
  })

const block = async () => {
  const confirmed = await confirm({
    title: `Bloquear a ${props.conversation.with}`,
    message: 'Ninguno de los dos podréis escribiros, comentar en lo del otro, seguir ni apuntaros a sus quedadas. La otra persona no recibe aviso.',
    confirmLabel: 'Bloquear',
    destructive: true,
  })
  if (!confirmed) return

  blocking.value = true
  router.post(route('messaging.block', props.conversation.id), {}, { onFinish: () => (blocking.value = false) })
}

watch(
  () => props.messages.length,
  () => nextTick(() => end.value?.scrollIntoView({ block: 'end' })),
  { immediate: true },
)

const send = () =>
  form.post(route('messaging.reply', props.conversation.id), {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => form.reset(),
  })
const archive = () => router.post(route('messaging.archive', props.conversation.id))

const time = (date: string) => new Date(date).toLocaleString('es-ES', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
</script>

<template>
  <Head :title="`Mensajes con ${conversation.with}`" />

  <WebLayout>
    <template #header>{{ conversation.with }}</template>

    <div class="mx-auto max-w-2xl space-y-4">
      <div class="flex flex-wrap items-center gap-4 text-[15px] [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_button]:inline-flex [&_button]:min-h-11 [&_button]:items-center">
        <Link :href="route('messaging.index')" class="text-link underline">Todos los mensajes</Link>
        <Link v-if="!conversation.blocked" :href="route('profile.show', conversation.other_id)" class="underline">Ver perfil</Link>
        <Link v-if="conversation.listing_id" :href="route('marketplace.show-listing', conversation.listing_id)" class="underline">
          {{ conversation.title }}
        </Link>
        <button type="button" class="underline" @click="archive">Archivar</button>
        <button v-if="!conversation.blocked" type="button" class="underline" :disabled="blocking" @click="block">Bloquear</button>
        <button type="button" class="underline" @click="openReport">Denunciar conversación</button>
      </div>

      <div class="space-y-6 rounded-[10px] border border-border bg-card p-4">
        <ol class="space-y-3">
          <li v-for="message in messages" :key="message.id" class="flex" :class="{ 'justify-end': message.mine }">
            <div class="max-w-[85%] rounded-[16px] px-4 py-2" :class="message.mine ? 'bg-primary text-primary-foreground' : 'bg-muted text-foreground'">
              <p class="whitespace-pre-line break-words">{{ message.content }}</p>
              <p class="mt-1 text-xs opacity-80">{{ time(message.sent_at) }}</p>
            </div>
          </li>
        </ol>

        <form v-if="!conversation.blocked && !conversation.suspended" class="space-y-3 border-t border-rule-soft pt-4" @submit.prevent="send">
          <Label for="reply" class="sr-only">Tu mensaje</Label>
          <Textarea id="reply" v-model="form.message" rows="2" maxlength="2000" placeholder="Escribe un mensaje" required />
          <p v-if="form.errors.message" class="text-sm text-destructive">{{ form.errors.message }}</p>
          <BigButton type="submit" :disabled="form.processing">Enviar</BigButton>
        </form>
        <p v-else class="border-t border-rule-soft pt-4 text-[15px] text-muted-foreground">
          {{ conversation.suspended ? 'Tu cuenta está suspendida: no puedes escribir.' : 'No puedes escribir en esta conversación.' }}
        </p>
        <div ref="end" />
      </div>
    </div>

    <Dialog v-model:open="reportOpen">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Denunciar conversación</DialogTitle>
          <DialogDescription>
            Cuéntanos qué pasa y lo revisaremos. Quien modera verá solo los últimos 20 mensajes de esta conversación.
          </DialogDescription>
        </DialogHeader>
        <div class="space-y-2">
          <Label for="report-conversation-reason">Motivo</Label>
          <Textarea
            id="report-conversation-reason"
            v-model="reportForm.reason"
            rows="4"
            maxlength="500"
            placeholder="Explica brevemente qué pasa en esta conversación"
          />
          <p v-if="reportForm.errors.reason" class="text-sm text-destructive">{{ reportForm.errors.reason }}</p>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="reportOpen = false">Cancelar</Button>
          <Button :disabled="reportForm.processing" @click="submitReport">Enviar</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </WebLayout>
</template>
