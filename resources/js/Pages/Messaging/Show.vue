<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps<{
  conversation: { id: number; title: string | null; listing_id: number | null; with: string }
  messages: { id: number; content: string; mine: boolean; sent_at: string }[]
}>()

const end = ref<HTMLElement | null>(null)
const form = useForm({ message: '' })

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
      <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <Link :href="route('messaging.index')" class="text-primary underline">Todos los mensajes</Link>
        <Link v-if="conversation.listing_id" :href="route('marketplace.show-listing', conversation.listing_id)" class="underline">
          {{ conversation.title }}
        </Link>
        <button type="button" class="underline" @click="archive">Archivar</button>
      </div>

      <PageCard>
        <ol class="space-y-3 pt-5">
          <li v-for="message in messages" :key="message.id" class="flex" :class="{ 'justify-end': message.mine }">
            <div class="max-w-[85%] rounded-2xl px-4 py-2" :class="message.mine ? 'bg-primary text-primary-foreground' : 'bg-card text-foreground'">
              <p class="whitespace-pre-line break-words">{{ message.content }}</p>
              <p class="mt-1 text-xs opacity-80">{{ time(message.sent_at) }}</p>
            </div>
          </li>
        </ol>

        <form class="mt-6 space-y-3" @submit.prevent="send">
          <Label for="reply" class="sr-only">Tu mensaje</Label>
          <Textarea id="reply" v-model="form.message" rows="2" maxlength="2000" placeholder="Escribe un mensaje" required />
          <p v-if="form.errors.message" class="text-sm text-destructive">{{ form.errors.message }}</p>
          <Button type="submit" :disabled="form.processing">Enviar</Button>
        </form>
        <div ref="end" />
      </PageCard>
    </div>
  </WebLayout>
</template>
